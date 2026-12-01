<?php

return [
    'driver' => env('SESSION_DRIVER', 'cookie'),
    'lifetime' => (int) env('SESSION_LIFETIME', 120),
    'expire_on_close' => false,
    'encrypt' => false,
    'cookie' => env('SESSION_COOKIE', 'opcoes_b3_session'),
    'path' => '/',
    'domain' => env('SESSION_COOKIE_DOMAIN'),
    'secure' => (bool) env('SESSION_COOKIE_SECURE', false),
    'http_only' => true,
    'same_site' => env('SESSION_SAME_SITE', 'strict'),
];
