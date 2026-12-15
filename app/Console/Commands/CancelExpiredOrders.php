<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:cancel-expired')]
#[Description('Cancela pedidos pendentes sem pagamento e devolve os itens ao estoque')]
class CancelExpiredOrders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $timeoutInMinutes = config('orders.pending_timeout_minutes');

        if ($timeoutInMinutes < 1) {
            $this->error('ORDER_PENDING_TIMEOUT_MINUTES precisa ser um número maior que zero.');

            return self::FAILURE;
        }

        $cancelledCount = 0;

        $expiredOrders = Order::where('status', 'pending')
            ->where('created_at', '<=', now()->subMinutes($timeoutInMinutes))
            ->lazyById(100);

        foreach ($expiredOrders as $order) {
            if ($order->cancelIfPending()) {
                $cancelledCount++;
            }
        }

        $this->info("Pedidos cancelados: {$cancelledCount}");

        return self::SUCCESS;
    }
}
