<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'uuid', 'user_id', 'package_id', 'name', 'status', 'cycle', 'price', 'setup_fee',
        'due_date', 'external_id', 'external_user_id', 'provision_data', 'provision_error',
        'suspended_at', 'terminated_at', 'cancelled_at', 'last_renewed_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'cycle' => BillingCycle::class,
        'price' => 'decimal:2',
        'setup_fee' => 'decimal:2',
        'due_date' => 'date',
        'provision_data' => 'array',
        'suspended_at' => 'datetime',
        'terminated_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'last_renewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->uuid ??= (string) Str::uuid();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function unpaidInvoice(): ?Invoice
    {
        return $this->invoices()->where('status', 'unpaid')->latest()->first();
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null && $this->due_date->isPast();
    }
}
