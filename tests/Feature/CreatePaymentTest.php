<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    Http::preventStrayRequests();
    config([
        'services.mercadopago.access_token' => 'token-de-teste',
        'app.frontend_url' => 'http://localhost:3000',
        'orders.payment_timeout_minutes' => 50,
    ]);

    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

function orderToPay(User $user, array $attributes = []): Order
{
    $order = Order::factory()->for($user)->create(['total' => 1599.98, ...$attributes]);
    OrderItem::factory()->for($order)->create(['quantity' => 2, 'price' => 799.99]);

    return $order;
}

function fakeMercadoPago(): void
{
    Http::fake(['api.mercadopago.com/v1/orders' => Http::response([
        'id' => 'ORDTST01',
        'checkout_url' => 'https://www.mercadopago.com.br/checkout/v1/redirect?order_id=ORDTST01',
    ], 201)]);
}

it('creates the payment with the amounts stored in the database', function () {
    fakeMercadoPago();
    $order = orderToPay($this->user, ['created_at' => now()->subMinutes(10)]);

    $this->postJson("/api/orders/{$order->id}/payment", ['total' => 1, 'total_amount' => '1.00'])
        ->assertOk()
        ->assertExactJson(['checkout_url' => 'https://www.mercadopago.com.br/checkout/v1/redirect?order_id=ORDTST01']);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer token-de-teste')
        && $request->hasHeader('X-Idempotency-Key')
        && $request['total_amount'] === '1599.98'
        && $request['items'][0]['unit_price'] === '799.99'
        && $request['items'][0]['quantity'] === 2
        && $request['external_reference'] === (string) $order->id
        && $request['payer']['email'] === $this->user->email
        && $request['expiration_time'] === 'PT40M'
        && $request['config']['online']['success_url'] === "http://localhost:3000/orders/{$order->id}");

    expect($order->fresh())
        ->mercado_pago_order_id->toBe('ORDTST01')
        ->status->toBe('pending');
});

it('reuses the same payment when the customer asks again', function () {
    fakeMercadoPago();
    $order = orderToPay($this->user);

    $first = $this->postJson("/api/orders/{$order->id}/payment")->assertOk()->json('checkout_url');
    $second = $this->postJson("/api/orders/{$order->id}/payment")->assertOk()->json('checkout_url');

    expect($second)->toBe($first);
    Http::assertSentCount(1);
});

it('does not let a customer pay for the order of another user', function () {
    Http::fake();
    $order = orderToPay(User::factory()->create());

    $this->postJson("/api/orders/{$order->id}/payment")->assertForbidden();

    Http::assertNothingSent();
});

it('requires authentication', function () {
    Http::fake();
    $order = orderToPay($this->user);
    $this->app['auth']->forgetGuards();

    $this->postJson("/api/orders/{$order->id}/payment")->assertUnauthorized();

    Http::assertNothingSent();
});

it('answers 401 instead of 500 when the accept header is missing too', function () {
    Http::fake();
    $order = orderToPay($this->user);
    $this->app['auth']->forgetGuards();

    $this->post("/api/orders/{$order->id}/payment")
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('refuses orders that can no longer be paid', function (string $status, int $ageInMinutes, string $message) {
    Http::fake();
    $order = orderToPay($this->user, [
        'status' => $status,
        'created_at' => now()->subMinutes($ageInMinutes),
        'checkout_url' => 'https://www.mercadopago.com.br/antigo',
    ]);

    $this->postJson("/api/orders/{$order->id}/payment")
        ->assertUnprocessable()
        ->assertJsonPath('errors.order.0', $message);

    Http::assertNothingSent();
})->with([
    'paid' => ['paid', 1, 'Este pedido não está mais aguardando pagamento.'],
    'cancelled' => ['cancelled', 1, 'Este pedido não está mais aguardando pagamento.'],
    'past the deadline' => ['pending', 50, 'O prazo para pagar este pedido terminou. Faça um novo pedido.'],
]);

it('lets the customer try again when mercado pago refuses the request', function () {
    Http::fake(['api.mercadopago.com/*' => Http::response(['message' => 'invalid'], 400)]);
    $order = orderToPay($this->user);

    $this->postJson("/api/orders/{$order->id}/payment")
        ->assertStatus(502)
        ->assertJsonPath('message', 'Não foi possível iniciar o pagamento. Tente de novo em instantes.');

    expect($order->fresh())
        ->checkout_url->toBeNull()
        ->status->toBe('pending');
});

it('expires the payment before the order is cancelled', function () {
    $defaults = require config_path('orders.php');

    expect($defaults['payment_timeout_minutes'])->toBeLessThan($defaults['pending_timeout_minutes']);
});
