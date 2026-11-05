<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::create([
            'name' => 'Tênis Masculinos',
            'slug' => 'tenis-masculinos',
        ]);

        // Mesma ordem do Figma: da esquerda para a direita, de cima para baixo
        $products = [
            [
                'name' => "Tênis Nike Air Force 1 '07 Masculino",
                'brand' => 'Nike',
                'price' => 799.99,
                'image' => 'sneaker-1.jpg',
                'colors' => ['Branco'],
                'sku' => 'NK-AF1',
            ],
            [
                'name' => 'Tênis Adidas Samba OG Unissex',
                'brand' => 'Adidas',
                'price' => 699.99,
                'image' => 'sneaker-2.jpg',
                'colors' => ['Preto'],
                'sku' => 'AD-SAMBA',
            ],
            [
                'name' => 'Tênis New Balance 9060 Unissex',
                'brand' => 'New Balance',
                'price' => 1199.99,
                'image' => 'sneaker-3.jpg',
                'colors' => ['Cinza'],
                'sku' => 'NB-9060',
            ],
            [
                'name' => 'Tênis Nike Air Max DN Masculino',
                'brand' => 'Nike',
                'price' => 999.99,
                'image' => 'sneaker-4.jpg',
                'colors' => ['Preto'],
                'sku' => 'NK-AMDN',
            ],
            [
                'name' => 'Tênis Adidas Ultraboost Light',
                'brand' => 'Adidas',
                'price' => 1299.99,
                'image' => 'sneaker-5.jpg',
                'colors' => ['Branco'],
                'sku' => 'AD-UBL',
            ],
            [
                'name' => 'Tênis New Balance 550 Unissex',
                'brand' => 'New Balance',
                'price' => 899.99,
                'image' => 'sneaker-6.jpg',
                'colors' => ['Branco'],
                'sku' => 'NB-550',
            ],
            [
                'name' => 'Tênis Puma Slipstream Lo Retro',
                'brand' => 'Puma',
                'price' => 599.99,
                'image' => 'sneaker-7.jpg',
                'colors' => ['Branco'],
                'sku' => 'PM-SLIP',
            ],
            [
                'name' => 'Tênis Nike Dunk Low Retro Panda',
                'brand' => 'Nike',
                'price' => 849.99,
                'image' => 'sneaker-8.jpg',
                'colors' => ['Preto'],
                'sku' => 'NK-DUNK',
            ],
            [
                'name' => 'Tênis Adidas Forum Low Classic',
                'brand' => 'Adidas',
                'price' => 649.99,
                'image' => 'sneaker-9.jpg',
                'colors' => ['Azul'],
                'sku' => 'AD-FORUM',
            ],
        ];

        $sizes = ['37', '38', '39', '40', '41', '42', '43', '44'];

        foreach ($products as $data) {
            $product = Product::create([
                'category_id' => $category->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'description' => 'Descrição de teste do ' . $data['name'] . '.',
                'price' => $data['price'],
                'type' => 'sneaker',
                'brand' => $data['brand'],
                'image' => 'images/products/' . $data['image'],
            ]);

            foreach ($data['colors'] as $color) {
                foreach ($sizes as $size) {
                    $product->variants()->create([
                        'size' => $size,
                        'color' => $color,
                        'sku' => $data['sku'] . '-' . strtoupper(substr($color, 0, 3)) . '-' . $size,
                        'stock' => fake()->numberBetween(0, 20),
                    ]);
                }
            }
        }
    }
}