<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    config(['orders.pending_timeout_minutes' => 60]);
});

/**
 * Cria um pedido de 2 unidades de uma variante que ficou com 3 em estoque.
 */
function createOrderWithItem(string $status, int $ageInMinutes): OrderItem
{
    $order = Order::factory()->create([
        'status' => $status,
        'created_at' => now()->subMinutes($ageInMinutes),
    ]);

    return OrderItem::factory()
        ->for($order)
        ->for(ProductVariant::factory()->state(['stock' => 3]), 'variant')
        ->create(['quantity' => 2]);
}

it('cancels an expired pending order and returns every item to stock', function () {
    $firstItem = createOrderWithItem('pending', 60);
    $secondItem = OrderItem::factory()
        ->for($firstItem->order)
        ->for(ProductVariant::factory()->state(['stock' => 0]), 'variant')
        ->create(['quantity' => 1]);

    $this->artisan('orders:cancel-expired')
        ->expectsOutput('Pedidos cancelados: 1')
        ->assertSuccessful();

    expect($firstItem->order->fresh()->status)->toBe('cancelled')
        ->and($firstItem->variant->fresh()->stock)->toBe(5)
        ->and($secondItem->variant->fresh()->stock)->toBe(1);
});

it('does not change orders that are recent or no longer pending', function (string $status, int $ageInMinutes) {
    $item = createOrderWithItem($status, $ageInMinutes);

    $this->artisan('orders:cancel-expired')->assertSuccessful();

    expect($item->order->fresh()->status)->toBe($status)
        ->and($item->variant->fresh()->stock)->toBe(3);
})->with([
    'pending within the deadline' => ['pending', 59],
    'paid' => ['paid', 120],
    'shipped' => ['shipped', 120],
    'already cancelled' => ['cancelled', 120],
]);

it('returns the stock only once when the command runs twice', function () {
    $item = createOrderWithItem('pending', 120);

    $this->artisan('orders:cancel-expired')->assertSuccessful();
    $this->artisan('orders:cancel-expired')->assertSuccessful();

    expect($item->variant->fresh()->stock)->toBe(5);
});

it('does not cancel an order that was paid after it was loaded', function () {
    $item = createOrderWithItem('pending', 120);
    $staleOrder = Order::find($item->order_id);
    Order::whereKey($item->order_id)->update(['status' => 'paid']);

    expect($staleOrder->cancelIfPending())->toBeFalse()
        ->and($staleOrder->status)->toBe('paid')
        ->and($item->variant->fresh()->stock)->toBe(3);
});

it('uses the configured deadline', function () {
    config(['orders.pending_timeout_minutes' => 10]);
    $item = createOrderWithItem('pending', 10);

    $this->artisan('orders:cancel-expired')->assertSuccessful();

    expect($item->order->fresh()->status)->toBe('cancelled');
});

it('fails without cancelling anything when the deadline is invalid', function () {
    config(['orders.pending_timeout_minutes' => 0]);
    $item = createOrderWithItem('pending', 120);

    $this->artisan('orders:cancel-expired')->assertFailed();

    expect($item->order->fresh()->status)->toBe('pending')
        ->and($item->variant->fresh()->stock)->toBe(3);
});
