<?php

/*
|--------------------------------------------------------------------------
| Mensagens de validação em português
|--------------------------------------------------------------------------
|
| Contém só as regras que a API usa. Ao usar uma regra nova num validate(),
| acrescente a tradução aqui; sem ela, o Laravel mostra a mensagem em inglês.
|
*/

return [

    'array' => 'O campo :attribute deve ser uma lista.',
    'email' => 'O campo :attribute deve ser um endereço de e-mail válido.',
    'exists' => 'O valor informado para :attribute não existe.',
    'in' => 'O valor informado para :attribute é inválido.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'max' => [
        'array' => 'O campo :attribute deve ter no máximo :max itens.',
        'numeric' => 'O campo :attribute deve ser no máximo :max.',
        'string' => 'O campo :attribute deve ter no máximo :max caracteres.',
    ],
    'min' => [
        'array' => 'O campo :attribute deve ter pelo menos :min item(ns).',
        'numeric' => 'O campo :attribute deve ser no mínimo :min.',
        'string' => 'O campo :attribute deve ter pelo menos :min caracteres.',
    ],
    'numeric' => 'O campo :attribute deve ser um número.',
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'Este :attribute já está cadastrado.',

    'custom' => [
        'items' => [
            'required' => 'Seu carrinho está vazio.',
        ],
        'items.*.product_variant_id' => [
            'exists' => 'Um dos produtos do carrinho não está mais disponível. Remova-o e tente de novo.',
        ],
    ],

    'attributes' => [
        'name' => 'nome',
        'email' => 'e-mail',
        'password' => 'senha',
        'items' => 'itens',
        'items.*.product_variant_id' => 'produto',
        'items.*.quantity' => 'quantidade',
        'q' => 'busca',
        'brand' => 'marca',
        'size' => 'tamanho',
        'color' => 'cor',
        'min_price' => 'preço mínimo',
        'max_price' => 'preço máximo',
        'sort' => 'ordenação',
        'per_page' => 'itens por página',
    ],

];
