<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'type' => $this->type,
            'brand' => $this->brand,
            'image' => $this->image ? asset($this->image) : null,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ],
            'variants' => $this->variants->map(fn($variant) => [
                'id' => $variant->id,
                'size' => $variant->size,
                'color' => $variant->color,
                'stock' => $variant->stock,
            ]),
        ];
    }
}