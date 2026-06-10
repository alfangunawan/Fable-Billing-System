<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'summary', 'description', 'driver',
        'status', 'stock', 'config', 'features', 'sort_order',
    ];

    protected $casts = [
        'config' => 'array',
        'features' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(PackagePrice::class)->orderBy('price');
    }

    public function activePrices(): HasMany
    {
        return $this->prices()->where('is_active', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function configValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }

    public function inStock(): bool
    {
        if ($this->stock === null) {
            return true;
        }

        return $this->stock > $this->orders()
            ->whereIn('status', ['pending', 'provisioning', 'active', 'suspended'])
            ->count();
    }

    public function cheapestPrice(): ?PackagePrice
    {
        return $this->activePrices->first();
    }
}
