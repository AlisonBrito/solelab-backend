<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('finds products no matter how the search is capitalized', function (string $search) {
    $wanted = Product::factory()->create(['name' => 'Air Force 1', 'brand' => 'Nike']);
    Product::factory()->create(['name' => 'Samba OG', 'brand' => 'Adidas']);

    $this->getJson('/api/products?'.http_build_query(['q' => $search]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $wanted->id);
})->with(['nike', 'NIKE', 'air force', 'nike AIR']);

it('always asks the database for the sizes in a fixed order', function () {
    // No SQLite a ordem sai certa mesmo sem ORDER BY, então o teste confere a própria consulta.
    expect((new Product)->variants()->toSql())->toContain('order by "id" asc');
});
