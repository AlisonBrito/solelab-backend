<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Prazo para pagar o pedido (em minutos)
    |--------------------------------------------------------------------------
    |
    | Pedidos "pending" mais antigos que este prazo são cancelados pelo comando
    | orders:cancel-expired e os itens voltam ao estoque.
    |
    | Ao integrar o Mercado Pago, este prazo precisa ser MAIOR que o prazo de
    | expiração do pagamento. Assim ninguém paga um pedido já cancelado.
    |
    */

    'pending_timeout_minutes' => (int) env('ORDER_PENDING_TIMEOUT_MINUTES', 60),

];
