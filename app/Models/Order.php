<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Order extends Model
{
   public function user(): BelongsTo
{
    return $this->belongsTo(\App\Models\User::class);
}

public function items(): HasMany
{
    return $this->hasMany(OrderItem::class);
}
    use HasFactory;

    protected $fillable = ['user_id', 'status', 'total'];
}
