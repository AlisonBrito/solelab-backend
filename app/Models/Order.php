<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    use HasFactory;

    protected $fillable = ['user_id', 'status', 'total', 'mercado_pago_order_id', 'checkout_url'];

    /**
     * Minutos inteiros que restam para pagar, contados desde a criação do pedido.
     */
    public function minutesLeftToPay(): int
    {
        $deadline = $this->created_at->copy()->addMinutes(config('orders.payment_timeout_minutes'));

        return max(0, (int) floor(now()->diffInMinutes($deadline)));
    }

    /**
     * Marca como pago somente se ainda estiver pendente. Avisos repetidos não têm efeito.
     */
    public function markAsPaidIfPending(): bool
    {
        $updatedRows = static::whereKey($this->getKey())
            ->where('status', 'pending')
            ->update(['status' => 'paid']);

        $this->refresh();

        return $updatedRows === 1;
    }

    /**
     * Cancela o pedido e devolve os itens ao estoque, somente se ele ainda estiver pendente.
     *
     * O status é conferido no próprio UPDATE, e não no objeto em memória, que pode estar
     * desatualizado. Assim o estoque nunca volta em dobro e um pedido pago não é cancelado.
     */
    public function cancelIfPending(): bool
    {
        $wasCancelled = DB::transaction(function (): bool {
            $updatedRows = static::whereKey($this->getKey())
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            if ($updatedRows === 0) {
                return false;
            }

            foreach ($this->items()->get() as $item) {
                ProductVariant::whereKey($item->product_variant_id)->increment('stock', $item->quantity);
            }

            return true;
        });

        $this->refresh();

        return $wasCancelled;
    }
}
