<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * This browser, as the API sees it. The ID lives in a long-lived cookie, so a browser keeps
 * the same device ID across sign-ins, like the apps' per-install ID; "My devices" uses it to
 * mark this device and the one that's streaming.
 */
class Device
{
    public const COOKIE = 'jtv_device';

    public static function id(): string
    {
        $request = request();
        $id = $request->attributes->get(self::COOKIE) ?? $request->cookie(self::COOKIE);
        if (!is_string($id) || !preg_match('/^web-[0-9a-f-]{36}$/', $id)) {
            $id = 'web-' . Str::uuid();
            $request->attributes->set(self::COOKIE, $id);
            cookie()->queue(cookie(self::COOKIE, $id, 60 * 24 * 365 * 2, null, null, null, true, false, 'lax'));
        }
        return $id;
    }

    /** "Chrome on Windows", shown in My devices and in "Now watching on …". */
    public static function label(?Request $request = null): string
    {
        $ua = ($request ?? request())->userAgent() ?? '';
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'CrOS') => 'Chromebook',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };
        return 'Web · ' . $browser . ($os ? " on $os" : '');
    }
}
