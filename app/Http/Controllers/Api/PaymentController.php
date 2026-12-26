<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MercadoPago;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /**
     * Devolve o link de pagamento do pedido. Não recebe valor nenhum do frontend.
     */
    public function store(Request $request, Order $order, MercadoPago $mercadoPago): JsonResponse
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        // Dois cliques seguidos esperam um pelo outro, para não criar duas cobranças.
        $checkoutUrl = Cache::lock("order-payment-{$order->id}", 60)->block(
            40,
            fn (): string => $this->checkoutUrlFor($order->refresh(), $mercadoPago),
        );

        return response()->json(['checkout_url' => $checkoutUrl]);
    }

    private function checkoutUrlFor(Order $order, MercadoPago $mercadoPago): string
    {
        if ($order->status !== 'pending') {
            throw ValidationException::withMessages([
                'order' => ['Este pedido não está mais aguardando pagamento.'],
            ]);
        }

        $minutesLeft = $order->minutesLeftToPay();

        if ($minutesLeft < 1) {
            throw ValidationException::withMessages([
                'order' => ['O prazo para pagar este pedido terminou. Faça um novo pedido.'],
            ]);
        }

        if ($order->checkout_url) {
            return $order->checkout_url;
        }

        try {
            $payment = $mercadoPago->createOrder($order, $minutesLeft);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            abort(502, 'Não foi possível iniciar o pagamento. Tente de novo em instantes.');
        }

        $order->update([
            'mercado_pago_order_id' => $payment['id'],
            'checkout_url' => $payment['checkout_url'],
        ]);

        return $payment['checkout_url'];
    }
}
