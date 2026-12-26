<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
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

        $response = $this->client()
            // A mesma chave vale para as novas tentativas automáticas, então repetir não cria outra cobrança.
            ->withHeaders(['X-Idempotency-Key' => (string) Str::uuid()])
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
     * Consulta a situação atual da cobrança.
     *
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function getOrder(string $mercadoPagoOrderId): array
    {
        return $this->client()->get("/v1/orders/{$mercadoPagoOrderId}")->throw()->json();
    }

    /**
     * Devolve o valor total ao cliente.
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function refundOrder(string $mercadoPagoOrderId): void
    {
        $this->client()
            // Chave fixa por cobrança: avisos repetidos não geram dois estornos.
            ->withHeaders(['X-Idempotency-Key' => "refund-{$mercadoPagoOrderId}"])
            ->send('POST', "/v1/orders/{$mercadoPagoOrderId}/refund")
            ->throw();
    }

    /**
     * Confere se o aviso veio mesmo do Mercado Pago.
     *
     * Só ele e nós temos a assinatura secreta. Refazemos a conta (HMAC) com os dados
     * recebidos: se o resultado for igual ao que veio no cabeçalho, o aviso é legítimo.
     */
    public function hasValidSignature(string $mercadoPagoOrderId, string $requestId, string $signatureHeader): bool
    {
        $secret = (string) config('services.mercadopago.webhook_secret');

        // Cabeçalho no formato "ts=1742505638683,v1=ced36ab6..."
        parse_str(str_replace(',', '&', str_replace(' ', '', $signatureHeader)), $signature);

        $timestamp = $signature['ts'] ?? null;
        $receivedHash = $signature['v1'] ?? null;

        if ($secret === '' || $mercadoPagoOrderId === '' || ! is_string($timestamp) || ! is_string($receivedHash)) {
            return false;
        }

        $manifest = 'id:'.strtolower($mercadoPagoOrderId).';'
            .($requestId === '' ? '' : "request-id:{$requestId};")
            ."ts:{$timestamp};";

        return hash_equals(hash_hmac('sha256', $manifest, $secret), $receivedHash);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://api.mercadopago.com')
            ->withToken(config('services.mercadopago.access_token'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->retry([300], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()));
    }

    /**
     * O Mercado Pago recebe valores como texto, com ponto e duas casas: "1299.90".
     */
    private function money(string|float|int $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
