<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::inRandomOrder()->first()?->id ?? Product::factory(),
            'size' => fake()->randomElement(['36', '37', '38', '39', '40', '41', '42', '43', '44']),
            'color' => fake()->randomElement(['Preto', 'Branco', 'Cinza', 'Azul', 'Vermelho']),
            'sku' => strtoupper(fake()->unique()->bothify('???-####')),
            'stock' => fake()->numberBetween(0, 50),
        ];
    }
}
