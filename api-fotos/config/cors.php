<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:3000',
        'http://127.0.0.1:3000',
        'https://witty-sky-0598a7e0f.4.azurestaticapps.net',
        'https://salmon-field-009f60d0f-preview.eastus2.4.azurestaticapps.net',
        'https://salmon-field-009f60d0f.4.azurestaticapps.net',
        // cuando tengas el dominio final:
         'https://fotos.cultura.gob.do',
        'https://admin-fotos.cultura.gob.do',

    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
