<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'number', 'user_id', 'order_id', 'type', 'status', 'items', 'total',
        'payment_method', 'due_date', 'paid_at',
    ];

    protected $casts = [
        'status' => InvoiceStatus::class,
        'items' => 'array',
        'total' => 'decimal:2',
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    public static function nextNumber(): string
    {
        $sequence = (static::max('id') ?? 0) + 1;

        return sprintf('INV-%s-%05d', now()->format('Ym'), $sequence);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isUnpaid(): bool
    {
        return $this->status === InvoiceStatus::Unpaid;
    }
}
