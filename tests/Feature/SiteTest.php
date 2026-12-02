<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SiteTest extends TestCase
{
    private const API = 'http://api.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['jtv.api_url' => self::API, 'jtv.public_api_url' => 'https://api.example.com', 'cache.default' => 'array']);
    }

    private function title(array $extra = []): array
    {
        return array_merge([
            'id' => 1, 'slug' => 'deepfake', 'kind' => 'film', 'name' => 'Deepfake', 'synopsis' => 'A story.',
            'year' => 2025, 'genres' => ['thriller'], 'rating' => '16', 'poster' => '/images/p.jpg', 'backdrop' => '/images/b.jpg', 'thumbnail' => '/images/t.jpg', 'mobile_backdrop' => '/images/m.jpg',
            'release_date' => '2025-08-15', 'cast' => [['name' => 'Nia Mwende', 'character' => 'Nia', 'role' => 'Lead']],
            'production' => ['directors' => ['A Director']],
        ], $extra);
    }

    private function fakeApi(array $extra = []): void
    {
        Http::fake($extra + [
            self::API . '/auth/login' => Http::response(['access_token' => 'A1', 'refresh_token' => 'R1', 'expires_in' => 3600]),
            self::API . '/me' => Http::response(['id' => 'u1', 'email' => 'v@example.com', 'display_name' => 'Viewer', 'plan_active' => true]),
            self::API . '/titles*' => Http::response(['items' => [$this->title(), $this->title(['id' => 2, 'slug' => 's', 'kind' => 'series', 'name' => 'Show']), $this->title(['id' => 3, 'slug' => 'c', 'name' => 'Third'])], 'total' => 3]),
            self::API . '/me/continue-watching*' => Http::response([]),
            self::API . '/me/titles/deepfake' => Http::response($this->title(['videos' => [
                ['id' => 7, 'name' => 'Deepfake', 'duration_s' => 1800, 'resume_position_s' => 600, 'completed' => false],
            ]])),
            self::API . '/billing/subscription' => Http::response(['active' => true, 'plan_name' => 'Monthly', 'max_streams' => 1, 'days_left' => 30, 'expires_at' => '2026-12-31T10:00:00Z']),
        ]);
    }

    private function signIn(): void
    {
        $this->post('/signin', ['email' => 'v@example.com', 'password' => 'secret123'])->assertRedirect('/');
    }

    public function test_signed_out_viewers_go_to_sign_in(): void
    {
        $this->get('/')->assertRedirect('/signin');
        $this->get('/signin')->assertOk()->assertSee('Unlimited films and series.');
    }

    public function test_sign_in_sends_the_browser_as_a_device(): void
    {
        $this->fakeApi();
        $this->signIn();
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/auth/login'
            && str_starts_with($r['device_id'], 'web-') && str_starts_with($r['client'], 'Web · '));
    }

    public function test_wrong_password(): void
    {
        Http::fake([self::API . '/auth/login' => Http::response(['detail' => 'invalid credentials'], 401)]);
        $this->from('/signin')->post('/signin', ['email' => 'v@example.com', 'password' => 'nope'])
            ->assertRedirect('/signin')->assertSessionHasErrors(['form' => 'Wrong email or password.']);
    }

    public function test_home_title_and_account_render(): void
    {
        $this->fakeApi();
        $this->signIn();
        $this->get('/')->assertOk()->assertSee('Top 10 newest titles')->assertSee('Series to binge')
            ->assertSee('https://api.example.com/images/b.jpg', false)->assertSee('https://api.example.com/images/m.jpg', false)->assertSee('PREMIUM');
        $this->get('/title/deepfake')->assertOk()->assertSee('Resume')->assertSee('20m left')
            ->assertSee('Nia Mwende')->assertSee('A Director')->assertSee('/watch/7?title=deepfake', false);
        $this->get('/account')->assertOk()->assertSee('Active until')->assertSee('Extend my plan');
    }

    public function test_expired_access_token_is_refreshed_once(): void
    {
        $this->fakeApi([
            self::API . '/auth/refresh' => Http::response(['access_token' => 'A2', 'refresh_token' => 'R2', 'expires_in' => 3600]),
            self::API . '/me' => fn (Request $r) => $r->hasHeader('Authorization', 'Bearer A1')
                ? Http::response(['detail' => 'expired'], 401)
                : Http::response(['id' => 'u1', 'email' => 'v@example.com', 'plan_active' => true]),
            self::API . '/billing/subscription' => fn (Request $r) => $r->hasHeader('Authorization', 'Bearer A1')
                ? Http::response(['detail' => 'expired'], 401)
                : Http::response(['active' => false, 'max_streams' => 1]),
        ]);
        $this->signIn();
        $this->get('/account')->assertOk()->assertSee('Start watching today');
        Http::assertSentCount(1 + 2 + 1 + 1); // login, /me (401 + retry), one refresh, subscription with the new token
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/auth/refresh' && $r['refresh_token'] === 'R1');
    }

    public function test_rejected_refresh_signs_out(): void
    {
        $this->fakeApi([
            self::API . '/auth/refresh' => Http::response(['detail' => 'revoked'], 401),
            self::API . '/billing/subscription' => Http::response(['detail' => 'expired'], 401),
            self::API . '/me' => Http::response(['detail' => 'expired'], 401),
        ]);
        $this->signIn();
        $this->get('/account')->assertRedirect('/signin');
        $this->get('/')->assertRedirect('/signin');
    }

    public function test_playback_start_returns_public_stream_url_and_stream_limit(): void
    {
        $this->fakeApi([
            self::API . '/playback/sessions' => Http::sequence()
                ->push(['detail' => 'limit', 'code' => 'stream_limit_reached', 'max_streams' => 1,
                    'open_streams' => [['device_label' => 'Living room TV', 'device_id' => 'tv1']]], 409)
                ->push(['session_id' => 's1', 'playback_token' => 'P', 'resume_position_s' => 600, 'heartbeat_interval_s' => 15,
                    'hls_url' => 'http://127.0.0.1:8000/stream/7/hls/master.m3u8?t=P']),
        ]);
        $this->signIn();
        $this->postJson('/watch/start', ['video_id' => 7])->assertStatus(409)
            ->assertJson(['code' => 'stream_limit_reached', 'max_streams' => 1])->assertJsonPath('open_streams.0.device_label', 'Living room TV');
        $this->postJson('/watch/start', ['video_id' => 7, 'takeover' => true])->assertOk()
            ->assertJson(['hls_url' => 'https://api.example.com/stream/7/hls/master.m3u8?t=P']);
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/playback/sessions' && $r['takeover'] === true
            && str_starts_with($r['device_id'], 'web-'));
    }

    public function test_heartbeat_passes_on_session_ended(): void
    {
        $this->fakeApi([self::API . '/playback/heartbeat' => Http::response(['detail' => 'taken_over', 'code' => 'session_ended'], 410)]);
        $this->signIn();
        $this->postJson('/watch/heartbeat', ['token' => 'P', 'position_s' => 12, 'playing' => true])
            ->assertStatus(410)->assertJson(['detail' => 'taken_over']);
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/playback/heartbeat' && $r->hasHeader('Authorization', 'Bearer P'));
    }

    public function test_checkout_follows_a_payment_already_in_progress(): void
    {
        $this->fakeApi([self::API . '/billing/checkout' => Http::response(
            ['detail' => 'payment in progress', 'code' => 'payment_in_progress', 'payment_id' => 'pay-1'], 409)]);
        $this->signIn();
        $this->post('/subscribe', ['plan_code' => 'monthly', 'phone' => '0712345678'])->assertRedirect('/subscribe/payments/pay-1');
    }

    public function test_link_tv_formats_the_code(): void
    {
        $this->fakeApi([self::API . '/auth/device/approve' => Http::response(['approved' => true, 'client' => 'Living room TV'])]);
        $this->signIn();
        $this->from('/account/link-tv')->post('/account/link-tv', ['code' => 'bcdf2345'])->assertSessionHas('linked', 'Living room TV');
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/auth/device/approve' && $r['user_code'] === 'BCDF-2345');
    }

    public function test_privacy_and_delete_pages_are_public(): void
    {
        $this->get('/privacy-policy')->assertOk()->assertSee('Privacy policy')->assertSee('Safaricom');
        $this->get('/terms')->assertOk()->assertSee('Terms of service')->assertSee("Plans don't renew automatically", false)
            ->assertSee('one screen at a time')->assertSee('/privacy-policy', false);
        $this->get('/register')->assertSee('/terms', false);
        $this->get('/delete-account')->assertOk()->assertSee('Sign in to delete')->assertSee('What we keep');
    }

    public function test_signed_in_viewer_deletes_their_account(): void
    {
        $this->fakeApi([
            self::API . '/me' => Http::response(['id' => 'u1', 'email' => 'v@example.com', 'has_password' => true, 'plan_active' => false]),
            self::API . '/me/delete' => Http::sequence()->push(['detail' => 'password is wrong'], 403)->push(null, 204),
            self::API . '/auth/logout' => Http::response(null, 204),
        ]);
        $this->signIn();
        $this->get('/delete-account')->assertOk()->assertSee('Signed in as')->assertSee('Delete my account');
        $this->from('/delete-account')->post('/delete-account', ['password' => 'x'])->assertSessionHasErrors('confirm');
        $this->from('/delete-account')->post('/delete-account', ['password' => 'wrong', 'confirm' => '1'])
            ->assertSessionHasErrors(['delete' => 'Your password is wrong.']);
        $this->post('/delete-account', ['password' => 'secret123', 'confirm' => '1'])->assertRedirect('/delete-account');
        $this->get('/delete-account')->assertSee('Your account has been deleted.');
        $this->get('/')->assertRedirect('/signin');
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/me/delete' && $r['password'] === 'secret123');
    }
}
