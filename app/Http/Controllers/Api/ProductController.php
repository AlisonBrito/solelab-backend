<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'brand' => 'nullable|string',
            'size' => 'nullable|string',
            'color' => 'nullable|string',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'sort' => 'nullable|in:relevance,price_asc,price_desc,newest',
            'per_page' => 'nullable|integer|min:1|max:48',
        ]);

        $brands = $this->csv($request, 'brand');
        $sizes = $this->csv($request, 'size');
        $colors = $this->csv($request, 'color');

        $query = Product::query()->with(['category', 'variants']);

        if ($brands) {
            $query->whereIn('brand', $brands);
        }

        // Tamanho e cor são avaliados na MESMA variante, e só contam as com estoque
        if ($sizes || $colors) {
            $query->whereHas('variants', function ($q) use ($sizes, $colors) {
                $q->where('stock', '>', 0);

                if ($sizes) {
                    $q->whereIn('size', $sizes);
                }

                if ($colors) {
                    $q->whereIn('color', $colors);
                }
            });
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->query('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->query('max_price'));
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderBy('id'),
        };

        $products = $query
            ->paginate($request->integer('per_page', 12))
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(Product $product)
    {
        $product->load(['category', 'variants']);

        return new ProductResource($product);
    }

    private function csv(Request $request, string $key): array
    {
        return array_values(array_filter(explode(',', (string) $request->query($key, ''))));
    }
}