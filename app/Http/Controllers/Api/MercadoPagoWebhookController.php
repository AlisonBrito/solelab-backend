<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MercadoPago;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MercadoPagoWebhookController extends Controller
{
    /**
     * Recebe o aviso do Mercado Pago. O aviso só diz "olhe a order X": o status e o valor
     * vêm sempre de uma consulta nossa à API, nunca do corpo da notificação.
     *
     * Qualquer resposta fora de 2xx faz o Mercado Pago enviar o aviso de novo mais tarde.
     */
    public function __invoke(Request $request, MercadoPago $mercadoPago): Response
    {
        // O parâmetro chega como "data.id", e o PHP troca o ponto por "_".
        $mercadoPagoOrderId = (string) $request->string('data_id');

        abort_unless($mercadoPago->hasValidSignature(
            $mercadoPagoOrderId,
            (string) $request->header('x-request-id'),
            (string) $request->header('x-signature'),
        ), 401);

        $order = Order::firstWhere('mercado_pago_order_id', $mercadoPagoOrderId);

        // Simulação do painel ou cobrança que não é nossa: não há o que fazer.
        if ($order === null) {
            return response()->noContent(200);
        }

        $payment = $mercadoPago->getOrder($mercadoPagoOrderId);

        if (! $this->isPaid($payment)) {
            return response()->noContent(200);
        }

        if (! $this->matchesOrder($payment, $order)) {
            Log::critical('Pagamento do Mercado Pago não confere com o pedido.', [
                'order_id' => $order->id,
                'mercado_pago_order_id' => $mercadoPagoOrderId,
            ]);

            return response()->noContent(200);
        }

        // Pago depois do cancelamento: o estoque já voltou à loja, então o dinheiro é devolvido.
        if (! $order->markAsPaidIfPending() && $order->status === 'cancelled') {
            $mercadoPago->refundOrder($mercadoPagoOrderId);

            Log::warning('Pagamento de pedido cancelado foi estornado.', ['order_id' => $order->id]);
        }

        return response()->noContent(200);
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function isPaid(array $payment): bool
    {
        return ($payment['status'] ?? null) === 'processed'
            && ($payment['status_detail'] ?? null) === 'accredited';
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function matchesOrder(array $payment, Order $order): bool
    {
        // Compara em centavos, para não depender de casas decimais de números quebrados.
        $orderTotalInCents = (int) round($order->total * 100);

        return ($payment['external_reference'] ?? null) === (string) $order->id
            && ($payment['currency'] ?? null) === 'BRL'
            && (int) round((float) ($payment['total_amount'] ?? 0) * 100) === $orderTotalInCents
            && (int) round((float) ($payment['total_paid_amount'] ?? 0) * 100) >= $orderTotalInCents;
    }
}
