<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function tryToLogin(string $email, string $password = 'senha-errada')
{
    return test()->postJson('/api/login', ['email' => $email, 'password' => $password]);
}

it('blocks the sixth login attempt in the same minute, even with the right password', function () {
    $user = User::factory()->create(['email' => 'cliente@teste.com', 'password' => 'senha12345']);

    foreach (range(1, 5) as $attempt) {
        tryToLogin($user->email)->assertUnprocessable();
    }

    // Trocar maiúsculas e minúsculas não pode zerar a contagem
    tryToLogin('CLIENTE@teste.com')->assertTooManyRequests();

    tryToLogin($user->email, 'senha12345')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('message', 'Muitas tentativas de login. Aguarde um minuto e tente de novo.');
});

it('allows logging in again after one minute', function () {
    $user = User::factory()->create(['password' => 'senha12345']);

    foreach (range(1, 6) as $attempt) {
        tryToLogin($user->email);
    }

    $this->travel(61)->seconds();

    tryToLogin($user->email, 'senha12345')->assertOk()->assertJsonStructure(['token']);
});

it('does not block other accounts when one is blocked', function () {
    $other = User::factory()->create(['password' => 'senha12345']);

    foreach (range(1, 6) as $attempt) {
        tryToLogin('alvo@teste.com');
    }

    tryToLogin($other->email, 'senha12345')->assertOk();
});

it('blocks one origin that tries many different accounts', function () {
    foreach (range(1, 30) as $attempt) {
        tryToLogin("conta{$attempt}@teste.com")->assertUnprocessable();
    }

    tryToLogin('conta31@teste.com')->assertTooManyRequests();
});

it('rejects a malformed email without breaking', function () {
    $this->postJson('/api/login', ['email' => ['x'], 'password' => 'y'])->assertUnprocessable();
});
