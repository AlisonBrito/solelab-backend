<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MercadoPago
{
    /**
     * Cria a cobrança no Checkout Pro (Orders API) com os valores gravados no banco.
     *
     * @return array{id: string, checkout_url: string}
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function createOrder(Order $order, int $expiresInMinutes): array
    {
        $order->loadMissing('user', 'items.variant.product');

        $returnUrl = rtrim(config('app.frontend_url'), '/')."/orders/{$order->id}";

        $response = Http::baseUrl('https://api.mercadopago.com')
            ->withToken(config('services.mercadopago.access_token'))
            // A mesma chave vale para as repetições abaixo, então repetir não cria outra cobrança.
            ->withHeaders(['X-Idempotency-Key' => (string) Str::uuid()])
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10)
            ->retry([200, 500], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()))
            ->post('/v1/orders', [
                'type' => 'online',
                'processing_mode' => 'manual',
                'total_amount' => $this->money($order->total),
                'external_reference' => (string) $order->id,
                'expiration_time' => "PT{$expiresInMinutes}M",
                'payer' => ['email' => $order->user->email],
                'items' => $order->items->map(fn (OrderItem $item): array => [
                    'title' => Str::limit("{$item->variant->product->name} (tamanho {$item->variant->size})", 250),
                    'quantity' => $item->quantity,
                    'unit_price' => $this->money($item->price),
                ])->all(),
                'config' => [
                    'default_payment_due_date' => "PT{$expiresInMinutes}M",
                    // Boleto leva dias para compensar, e o pedido é cancelado antes disso.
                    'payment_method' => ['not_allowed_types' => ['ticket']],
                    'online' => [
                        'success_url' => $returnUrl,
                        'pending_url' => $returnUrl,
                        'failure_url' => $returnUrl,
                        'auto_return' => 'all',
                    ],
                ],
            ])
            ->throw();

        return [
            'id' => $response->json('id'),
            'checkout_url' => $response->json('checkout_url'),
        ];
    }

    /**
     * O Mercado Pago recebe valores como texto, com ponto e duas casas: "1299.90".
     */
    private function money(string|float|int $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
