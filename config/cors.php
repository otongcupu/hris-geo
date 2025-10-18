<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'], // atau whitelist domain prod kamu
    'allowed_headers' => ['*'],
    'supports_credentials' => false,
];
