<?php

use App\Models\Order;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'services.mercadopago.access_token' => 'token-de-teste',
        'services.mercadopago.webhook_secret' => 'segredo',
    ]);
});

function orderAwaitingPayment(string $status = 'pending'): Order
{
    return Order::factory()->create([
        'status' => $status,
        'total' => 999.99,
        'mercado_pago_order_id' => 'ORDTST01ABC',
    ]);
}

function fakePayment(Order $order, array $changes = []): void
{
    Http::fake([
        'api.mercadopago.com/v1/orders/ORDTST01ABC/refund' => Http::response(['status' => 'refunded'], 201),
        'api.mercadopago.com/v1/orders/ORDTST01ABC' => Http::response([
            'id' => 'ORDTST01ABC',
            'status' => 'processed',
            'status_detail' => 'accredited',
            'external_reference' => (string) $order->id,
            'currency' => 'BRL',
            'total_amount' => '999.99',
            'total_paid_amount' => '999.99',
            ...$changes,
        ]),
    ]);
}

function notifyWebhook(string $secret = 'segredo', string $signedId = 'ordtst01abc', string $id = 'ORDTST01ABC'): TestResponse
{
    $hash = hash_hmac('sha256', "id:{$signedId};request-id:req-1;ts:1742505638683;", $secret);

    return test()->postJson(
        "/api/webhooks/mercadopago?data.id={$id}&type=order",
        ['type' => 'order', 'action' => 'order.processed', 'data' => ['id' => $id, 'status' => 'processed']],
        ['x-request-id' => 'req-1', 'x-signature' => "ts=1742505638683,v1={$hash}"],
    );
}

it('marks the order as paid when mercado pago confirms the payment', function () {
    $order = orderAwaitingPayment();
    fakePayment($order);

    notifyWebhook()->assertOk();

    expect($order->fresh()->status)->toBe('paid');
});

it('rejects notifications without a valid signature', function (Closure $send) {
    Http::fake();
    $order = orderAwaitingPayment();

    $send()->assertUnauthorized();

    expect($order->fresh()->status)->toBe('pending');
    Http::assertNothingSent();
})->with([
    'wrong secret' => [fn () => notifyWebhook(secret: 'outro')],
    'signature of another order' => [fn () => notifyWebhook(signedId: 'ordtst01xyz')],
    'no signature' => [fn () => test()->postJson('/api/webhooks/mercadopago?data.id=ORDTST01ABC')],
]);

it('rejects everything while the secret is not configured', function () {
    config(['services.mercadopago.webhook_secret' => null]);
    orderAwaitingPayment();

    notifyWebhook(secret: '')->assertUnauthorized();
});

it('does not mark the order as paid when the payment does not match', function (array $changes) {
    $order = orderAwaitingPayment();
    fakePayment($order, $changes);

    notifyWebhook()->assertOk();

    expect($order->fresh()->status)->toBe('pending');
})->with([
    'not paid yet' => [['status' => 'created', 'status_detail' => 'created']],
    'rejected' => [['status' => 'failed', 'status_detail' => 'rejected_by_issuer']],
    'different total' => [['total_amount' => '1.00', 'total_paid_amount' => '1.00']],
    'paid less than the total' => [['total_paid_amount' => '1.00']],
    'another order' => [['external_reference' => '999']],
    'another currency' => [['currency' => 'ARS']],
]);

it('ignores repeated notifications', function (string $status) {
    $order = orderAwaitingPayment($status);
    fakePayment($order);

    notifyWebhook()->assertOk();
    notifyWebhook()->assertOk();

    expect($order->fresh()->status)->toBe($status);
    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
})->with(['paid', 'shipped']);

it('refunds a payment that arrives after the order was cancelled', function () {
    $order = orderAwaitingPayment('cancelled');
    fakePayment($order);

    notifyWebhook()->assertOk();

    expect($order->fresh()->status)->toBe('cancelled');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/v1/orders/ORDTST01ABC/refund')
        && $request->hasHeader('X-Idempotency-Key', 'refund-ORDTST01ABC'));
});

it('asks for a new notification when mercado pago cannot be consulted', function () {
    $order = orderAwaitingPayment();
    Http::fake(['api.mercadopago.com/*' => Http::response([], 500)]);

    notifyWebhook()->assertServerError();

    expect($order->fresh()->status)->toBe('pending');
});

it('accepts the panel simulation of an unknown order without doing anything', function () {
    Http::fake();

    notifyWebhook(signedId: 'ordtst01xyz', id: 'ORDTST01XYZ')->assertOk();

    Http::assertNothingSent();
});
