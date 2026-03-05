<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout', 'register'],

    'allowed_methods' => ['*'],

    // 👇 SỬA ĐOẠN NÀY: Thêm dòng IP của máy bạn vào
    'allowed_origins' => [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://10.18.15.179:5173', // <--- Thêm dòng này (Quan trọng!)
        'http://192.168.100.160:5173',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // 👇 Giữ nguyên true để đăng nhập được
    'supports_credentials' => true,

];