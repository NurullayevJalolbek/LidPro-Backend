<?php

return [
    'frontend_url' => env('LIDPRO_FRONTEND_URL', env('APP_ENV') === 'production' ? 'https://lidpro-crm.duckdns.org' : 'http://127.0.0.1:3000'),
    'seeder' => [
        'super_admin_password' => env('LIDPRO_SUPER_ADMIN_PASSWORD'),
        'admin_password' => env('LIDPRO_ADMIN_PASSWORD'),
    ],
];
