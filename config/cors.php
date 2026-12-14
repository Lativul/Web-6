<?php

// Codelab 5.1: hasil `php artisan config:publish cors` (nilai bawaan).
return [

    // Route yang diberi aturan CORS
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Origin FRONTEND yang diizinkan (bukan alamat API).
    // ['*'] hanya untuk pengembangan; contoh produksi: ['http://localhost:5173']
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // JWT dikirim lewat header Authorization (eksplisit), jadi tetap false
    'supports_credentials' => false,

];
