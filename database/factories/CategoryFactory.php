<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;


class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Tênis Masculinos', 'Tênis Femininos', 'Vestuário de Luxo',
            'Acessórios', 'Edições Limitadas', 'Casual',
        ]);
        return [
            'name' => $name,
            'slug' => Str::slug($name),
        ];
    }
}
