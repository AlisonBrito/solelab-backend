<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        $dir = public_path('images/products');

        $files = is_dir($dir)
            ? array_values(array_filter(
                scandir($dir),
                fn($file) => preg_match('/\.(jpe?g|png|webp)$/i', $file)
            ))
            : [];

        if (empty($files)) {
            $this->command->warn('Nenhuma imagem encontrada em public/images/products.');
            return;
        }

        foreach (Product::orderBy('id')->get() as $index => $product) {
            $product->update([
                'image' => 'images/products/' . $files[$index % count($files)],
            ]);
        }

        $this->command->info('Imagens atribuídas aos produtos.');
    }
}