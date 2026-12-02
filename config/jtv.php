<?php

return [
    // Where this server reaches the streamer API (can be an internal address).
    'api_url' => rtrim(env('JTV_API_URL', 'http://127.0.0.1:8000'), '/'),

    // The API's address as viewers' browsers see it: artwork and the HLS stream load from here.
    // The API must list this site's origin in STREAMER_CORS_ORIGINS for the player to work.
    'public_api_url' => rtrim(env('JTV_PUBLIC_API_URL', env('JTV_API_URL', 'http://127.0.0.1:8000')), '/'),

    'timeout' => (int) env('JTV_API_TIMEOUT', 15),

    // Web OAuth client for "Continue with Google". Empty hides the button. The site's origin
    // must be an Authorised JavaScript origin of this client in Google Cloud.
    'google_client_id' => env('JTV_GOOGLE_CLIENT_ID', ''),

    // Shows "Simulate PIN entered / cancelled" while paying. Only for an API with STREAMER_MPESA_ENV=fake.
    'dev_tools' => (bool) env('JTV_DEV_TOOLS', false),

    'play_store_url' => env('JTV_PLAY_STORE_URL', 'https://play.google.com/store/apps/details?id=com.jmedia.tv'),

    // Shown on the privacy policy and delete-account pages (used by Google Play).
    'company' => env('JTV_COMPANY', 'JTV'),
    'support_email' => env('JTV_SUPPORT_EMAIL', 'support@jmediatv.co.ke'),
    'policy_updated' => env('JTV_POLICY_UPDATED', '2026-12-01'),
    'terms_updated' => env('JTV_TERMS_UPDATED', '2026-12-02'),
];
