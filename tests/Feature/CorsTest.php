<?php

it('lets only the store website call the api from a browser', function (string $origin) {
    $response = $this->call('OPTIONS', '/api/orders', server: [
        'HTTP_ORIGIN' => $origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
    ]);

    // O navegador só libera a resposta quando este valor é igual ao endereço do site que chamou.
    $response->assertHeader('Access-Control-Allow-Origin', config('cors.allowed_origins')[0]);
    expect(config('cors.allowed_origins'))->toHaveCount(1)->not->toContain('*');
})->with(['http://localhost:3000', 'https://site-estranho.example']);
