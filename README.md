# JTV website

The JTV streaming site. It looks and works like the Jmedia phone, tablet and TV apps:

- Home: a featured hero, Continue watching, Top 10, and genre rows.
- Search, title details (episodes, cast, production), and the player.
- Account, M-Pesa subscribe, payment history, My devices, Link a TV, and profile.

It's Laravel 10 with Blade, plain CSS and a little JavaScript. There's no database. Everything comes from the
streamer API (`jammotv-streamer`).

## Run it

```
composer install
cp .env.example .env && php artisan key:generate
php artisan serve --host 0.0.0.0 --port 8200
```

## Settings (`.env`)

| Setting | What it is |
|---|---|
| `JTV_API_URL` | The API, as this server reaches it, e.g. `http://127.0.0.1:8000` on the same machine |
| `JTV_PUBLIC_API_URL` | The API as viewers' browsers reach it, e.g. `https://api.jmedia.co.ke`. Artwork and the video stream load from here |
| `JTV_GOOGLE_CLIENT_ID` | The web OAuth client for "Continue with Google". Leave it empty to hide the button. Add the site's origin to the client's **Authorised JavaScript origins** in Google Cloud |
| `JTV_DEV_TOOLS` | `true` shows the fake M-Pesa buttons. Use it only against an API running with `STREAMER_MPESA_ENV=fake` |
| `SESSION_LIFETIME` | How long a viewer stays signed in, in minutes. The default, `86400`, is 60 days |

**The API must allow this site.** List the site's origin in the API's `STREAMER_CORS_ORIGINS`, for example
`["https://jmedia.co.ke"]`. In production, also list it in the `map $http_origin` block of the API's
`deploy/nginx.conf`: video segments sent through X-Accel lose the API's own CORS headers, and nginx adds them back.
Without both, the player can't load the stream.

## How it works

- **Sign-in.** The viewer's access and refresh tokens stay on the server, in the cache, under a random key
  kept in the session. They never reach the browser. When the access token expires, one request refreshes it
  under a lock and the others use the new pair. Refresh tokens rotate, and reusing an old one makes the API
  revoke the sign-in, so the refresh must happen only once. If the refresh is refused, the viewer is sent to
  sign in again.
- **Devices.** Each browser gets a long-lived `jtv_device` cookie (`web-<uuid>`). The site sends it as the
  `device_id` when signing in and when playing. It also sends a label such as "Web · Chrome on Windows".
  *My devices* uses both to mark this browser and the device that's streaming.
- **Playback** follows the same rules as the apps:
  1. Start a session with `POST /playback/sessions`. The account allows one screen.
  2. If another device is already playing, the API answers 409. The player then offers *Watch here instead*,
     which retries with `takeover: true`.
  3. The player plays `hls_url` with hls.js. Safari plays HLS natively instead.
  4. It sends a heartbeat every `heartbeat_interval_s`, including while paused.
  5. A 410 stops playback and explains why, for example "taken_over".
  6. On leaving the page, it sends the last position and stops the session with `sendBeacon`.
  7. The settings menu offers Quality (Auto or a fixed height) and Speed.
- **Subscribe** sends an M-Pesa STK push. The payment page then polls until the payment succeeds or fails. If
  a payment is already waiting, the site follows that one.

## Tests

```
php artisan test
```

The API is faked with `Http::fake`. The tests cover:

- sign-in;
- a single token refresh, and sign-out when the refresh is rejected;
- the pages;
- the stream limit and takeover;
- the public stream URL;
- heartbeats after a session ends;
- a payment already in progress;
- TV codes.
