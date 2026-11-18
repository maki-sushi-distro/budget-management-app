<?php

$frontend = parse_url((string) env('FRONTEND_URL', 'http://localhost:5173'));
$origin = is_array($frontend) && in_array($frontend['scheme'] ?? '', ['http', 'https'], true) && isset($frontend['host'])
    ? $frontend['scheme'].'://'.$frontend['host'].(isset($frontend['port']) ? ':'.$frontend['port'] : '')
    : null;

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => $origin === null ? [] : [$origin],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Content-Type', 'X-XSRF-TOKEN', 'X-Requested-With'],
    'exposed_headers' => ['Retry-After'],
    'max_age' => 600,
    'supports_credentials' => true,
];
