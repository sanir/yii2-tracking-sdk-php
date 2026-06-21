<?php

/**
 * Snippet to merge into your Yii2 application configuration
 * (config/web.php and/or config/console.php).
 *
 * Keep the API key out of source control — read it from params/env instead.
 */

return [
    'components' => [
        'aftership' => [
            'class' => \aftership\yii2\tracking\Connection::class,

            // Required. Prefer an env var or params-local.php over a literal.
            'apiKey' => getenv('AFTERSHIP_API_KEY') ?: 'YOUR_API_KEY',

            // Optional — only needed for AES / RSA auth.
            // 'authenticationType' => \Tracking\Config::AUTHENTICATION_TYPE_AES,
            // 'apiSecret' => getenv('AFTERSHIP_API_SECRET') ?: null,

            // Optional tuning (SDK defaults used when omitted).
            // 'domain' => 'https://api.aftership.com',
            // 'maxRetry' => 2,
            // 'timeout' => 30000,
            // 'proxy' => 'user:pass@host:8080',
        ],
    ],
];
