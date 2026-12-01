<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Exceptions\SignedOutException;
use App\Support\Device;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * The streamer API, called as the signed-in viewer.
 *
 * The viewer's access and refresh tokens never reach the browser. They're kept in the cache
 * under a random key held in the session (not in the session itself), because the browser can
 * make several requests at once: when the access token expires, one request refreshes it under
 * a lock and the others pick up the new pair. Refresh tokens rotate, and reusing an old one
 * makes the API revoke the whole sign-in, so a refresh must never run twice.
 */
class Jammo
{
    private const KEY = 'jtv.tokens';
    private const NAME = 'jtv.name';

    // ---- signing in -------------------------------------------------------------------------

    public function signIn(string $email, string $password): void
    {
        $response = $this->guest()->post('/auth/login', [
            'email' => $email, 'password' => $password,
            'client' => Device::label(), 'device_id' => Device::id(),
        ]);
        if ($response->status() === 401) {
            throw new ApiException(401, 'Wrong email or password.', 'invalid_credentials');
        }
        $this->keep($this->ok($response));
    }

    /** Creates the account, then signs in with it. */
    public function register(string $name, string $email, string $password, ?string $phone): void
    {
        $this->ok($this->guest()->post('/auth/register', array_filter([
            'display_name' => $name, 'email' => $email, 'password' => $password, 'phone' => $phone,
        ], fn ($v) => $v !== null && $v !== '')), [409 => 'An account with this email already exists. Sign in instead.']);
        $this->signIn($email, $password);
    }

    public function signInWithGoogle(string $idToken): array
    {
        $pair = $this->ok($this->guest()->post('/auth/google', [
            'id_token' => $idToken, 'client' => Device::label(), 'device_id' => Device::id(),
        ]), [401 => "Google sign-in didn't work. Try again."]);
        $this->keep($pair);
        return $pair;
    }

    public function signedIn(): bool
    {
        return $this->tokens() !== null;
    }

    public function signOut(): void
    {
        $tokens = $this->tokens();
        if ($tokens) {
            try {
                $this->guest()->post('/auth/logout', ['refresh_token' => $tokens['refresh']]);
            } catch (ConnectionException) {
                // Signing out here still works when the API is down.
            }
        }
        $this->forget();
    }

    public function signOutEverywhere(): void
    {
        try {
            $this->post('/auth/logout-everywhere');
        } finally {
            $this->forget();
        }
    }

    /** First name or email, for the avatar, without a request. */
    public static function displayName(): ?string
    {
        return Session::get(self::NAME);
    }

    public function remember(array $account): void
    {
        Session::put(self::NAME, ($account['display_name'] ?? '') ?: ($account['email'] ?? null));
    }

    // ---- requests ---------------------------------------------------------------------------

    public function get(string $path, array $query = []): array
    {
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
        return $this->send(fn (PendingRequest $r) => $r->get($path, $query));
    }

    public function post(string $path, array $body = [], array $messages = []): array
    {
        return $this->send(fn (PendingRequest $r) => $r->post($path, (object) $body), $messages);
    }

    public function patch(string $path, array $body, array $messages = []): array
    {
        return $this->send(fn (PendingRequest $r) => $r->patch($path, (object) $body), $messages);
    }

    public function put(string $path, array $body, array $messages = []): array
    {
        return $this->send(fn (PendingRequest $r) => $r->put($path, (object) $body), $messages);
    }

    public function delete(string $path): array
    {
        return $this->send(fn (PendingRequest $r) => $r->delete($path));
    }

    /** Calls authorised with a playback token (heartbeat, stop). No refresh: a 401/410 ends playback. */
    public function playback(string $path, string $playbackToken, array $body = []): Response
    {
        try {
            return $this->guest()->withToken($playbackToken)->post($path, (object) $body);
        } catch (ConnectionException) {
            throw $this->unreachable();
        }
    }

    /** Calls that need no sign-in (plans). */
    public function public(string $path, array $query = []): array
    {
        try {
            return $this->ok($this->guest()->get($path, $query));
        } catch (ConnectionException) {
            throw $this->unreachable();
        }
    }

    /** Full URL for an API image path such as /images/x.jpg. */
    public static function imageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        return str_starts_with($path, 'http') ? $path : config('jtv.public_api_url') . '/' . ltrim($path, '/');
    }

    /** The API builds stream URLs from the address it was called on; point them at its public one. */
    public static function publicStreamUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        $parts = parse_url($url);
        $tail = ($parts['path'] ?? '') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        return config('jtv.public_api_url') . $tail;
    }

    // ---- internals --------------------------------------------------------------------------

    private function send(callable $call, array $messages = []): array
    {
        $tokens = $this->tokens() ?? throw new SignedOutException();
        try {
            $response = $call($this->guest()->withToken($tokens['access']));
            if ($response->status() === 401) {
                $this->refresh($tokens['access']);
                $response = $call($this->guest()->withToken($this->tokens()['access']));
                if ($response->status() === 401) {
                    $this->forget();
                    throw new SignedOutException(expired: true);
                }
            }
        } catch (ConnectionException) {
            throw $this->unreachable();
        }
        return $this->ok($response, $messages);
    }

    /** Swaps the refresh token for a new pair, once, however many requests saw the 401. */
    private function refresh(string $staleAccess): void
    {
        $key = Session::get(self::KEY);
        Cache::lock("jtv.refresh.$key", 20)->block(15, function () use ($staleAccess) {
            $tokens = $this->tokens() ?? throw new SignedOutException(expired: true);
            if ($tokens['access'] !== $staleAccess) {
                return; // another request already refreshed
            }
            $response = $this->guest()->post('/auth/refresh', ['refresh_token' => $tokens['refresh']]);
            if ($response->clientError()) {
                $this->forget();
                throw new SignedOutException(expired: true);
            }
            $this->store($this->ok($response));
        });
    }

    private function keep(array $pair): void
    {
        $this->forget();
        Session::regenerate();
        Session::put(self::KEY, Str::random(40));
        $this->store($pair);
    }

    private function store(array $pair): void
    {
        Cache::put($this->cacheKey(), [
            'access' => $pair['access_token'], 'refresh' => $pair['refresh_token'],
        ], now()->addDays(config('session.lifetime') / 1440 + 1));
    }

    private function tokens(): ?array
    {
        return Session::has(self::KEY) ? Cache::get($this->cacheKey()) : null;
    }

    private function forget(): void
    {
        if (Session::has(self::KEY)) {
            Cache::forget($this->cacheKey());
        }
        Session::forget([self::KEY, self::NAME]);
    }

    private function cacheKey(): string
    {
        return 'jtv.tokens.' . Session::get(self::KEY);
    }

    private function guest(): PendingRequest
    {
        return Http::baseUrl(config('jtv.api_url'))->acceptJson()->timeout(config('jtv.timeout'))->throwIf(false);
    }

    private function ok(Response $response, array $messages = []): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }
        $body = $response->json() ?? [];
        $detail = $body['detail'] ?? $body['error_description'] ?? null;
        if (is_array($detail)) { // validation errors: [{loc, msg}]
            $detail = collect($detail)->pluck('msg')->map(fn ($m) => preg_replace('/^Value error, /', '', $m))->implode(' ');
        }
        $message = $messages[$response->status()] ?? ($detail ? Str::ucfirst($detail) . (str_ends_with($detail, '.') ? '' : '.') : null)
            ?? 'Something went wrong (' . $response->status() . '). Try again.';
        throw new ApiException($response->status(), $message, $body['code'] ?? $body['error'] ?? null, $body);
    }

    private function unreachable(): ApiException
    {
        return new ApiException(0, "Can't reach Jmedia right now. Check your connection and try again.");
    }
}
