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
        $products = Product::with(['category', 'variants'])->paginate(12);

        return ProductResource::collection($products);
    }

    public function show(Product $product)
    {
        $product->load(['category', 'variants']);

        return new ProductResource($product);
    }
}