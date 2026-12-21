<?php

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

/**
 * @param  array<int, array{product_variant_id: int, quantity: int}>  $items
 */
function checkout(array $items): TestResponse
{
    return test()->postJson('/api/orders', ['items' => $items]);
}

it('sells the last pair only once', function () {
    $variant = ProductVariant::factory()->create(['stock' => 1]);

    checkout([['product_variant_id' => $variant->id, 'quantity' => 1]])->assertCreated();
    checkout([['product_variant_id' => $variant->id, 'quantity' => 1]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    expect($variant->fresh()->stock)->toBe(0)
        ->and(Order::count())->toBe(1);
});

it('refuses the order when another purchase takes the stock after it was read', function () {
    $variant = ProductVariant::factory()->create(['stock' => 1]);

    // Simula outra compra levando o último par logo depois que o checkout leu a variante.
    $alreadyTaken = false;
    ProductVariant::retrieved(function (ProductVariant $loaded) use (&$alreadyTaken) {
        if (! $alreadyTaken) {
            $alreadyTaken = true;
            ProductVariant::whereKey($loaded->id)->update(['stock' => 0]);
        }
    });

    checkout([['product_variant_id' => $variant->id, 'quantity' => 1]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    // A simulação roda dentro da transação do checkout, que é desfeita na recusa;
    // por isso basta conferir que o estoque nunca ficou negativo.
    expect($variant->fresh()->stock)->toBeGreaterThanOrEqual(0)
        ->and(Order::count())->toBe(0);
});

it('saves nothing when one of the items is out of stock', function () {
    $available = ProductVariant::factory()->create(['stock' => 5]);
    $soldOut = ProductVariant::factory()->create(['stock' => 1]);

    checkout([
        ['product_variant_id' => $available->id, 'quantity' => 2],
        ['product_variant_id' => $soldOut->id, 'quantity' => 2],
    ])->assertUnprocessable();

    expect($available->fresh()->stock)->toBe(5)
        ->and($soldOut->fresh()->stock)->toBe(1)
        ->and(Order::count())->toBe(0);
});
