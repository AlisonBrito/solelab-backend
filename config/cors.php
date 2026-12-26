<?php

return [

    // Só o site da SoleLab pode chamar a API pelo navegador.
    // Postman e o webhook do Mercado Pago não passam por esta regra.
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
