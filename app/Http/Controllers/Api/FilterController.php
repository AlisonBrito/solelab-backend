<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class FilterController extends Controller
{
    public function index()
    {
        $brands = Product::select('brand', DB::raw('count(*) as total'))
            ->whereNotNull('brand')
            ->groupBy('brand')
            ->orderBy('brand')
            ->get();

        $sizes = ProductVariant::select('size')->distinct()->orderBy('size')->pluck('size');
        $colors = ProductVariant::select('color')->distinct()->orderBy('color')->pluck('color');

        return response()->json([
            'brands' => $brands,
            'sizes' => $sizes,
            'colors' => $colors,
            'price' => [
                'min' => (float) Product::min('price'),
                'max' => (float) Product::max('price'),
            ],
        ]);
    }
}