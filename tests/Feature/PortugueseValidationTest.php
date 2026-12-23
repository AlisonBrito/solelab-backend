<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('explains registration errors in portuguese', function () {
    $this->postJson('/api/register', ['email' => 'invalido', 'password' => '123'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'O campo nome é obrigatório. (e mais 2 erros)')
        ->assertJsonPath('errors.name.0', 'O campo nome é obrigatório.')
        ->assertJsonPath('errors.email.0', 'O campo e-mail deve ser um endereço de e-mail válido.')
        ->assertJsonPath('errors.password.0', 'O campo senha deve ter pelo menos 8 caracteres.');
});

it('explains in portuguese that the email is already registered', function () {
    $user = User::factory()->create();

    $this->postJson('/api/register', [
        'name' => 'Outra pessoa',
        'email' => $user->email,
        'password' => 'senha12345',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Este e-mail já está cadastrado.');
});

it('explains checkout errors in portuguese', function (array $items, string $field, string $message) {
    Sanctum::actingAs(User::factory()->create());

    $response = $this->postJson('/api/orders', ['items' => $items])->assertUnprocessable();

    expect($response->json('errors')[$field][0])->toBe($message);
})->with([
    'empty cart' => [[], 'items', 'Seu carrinho está vazio.'],
    'product that no longer exists' => [
        [['product_variant_id' => 999, 'quantity' => 1]],
        'items.0.product_variant_id',
        'Um dos produtos do carrinho não está mais disponível. Remova-o e tente de novo.',
    ],
]);
