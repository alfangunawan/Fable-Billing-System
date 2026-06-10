<?php

namespace App\Support;

use App\Models\Setting;

class Money
{
    public static function currency(): string
    {
        return (string) Setting::get('billing.currency', 'IDR');
    }

    public static function format(float|int|string|null $amount): string
    {
        $amount = (float) ($amount ?? 0);

        return match (self::currency()) {
            'IDR' => 'Rp '.number_format($amount, 0, ',', '.'),
            'USD' => '$'.number_format($amount, 2),
            'EUR' => '€'.number_format($amount, 2),
            default => self::currency().' '.number_format($amount, 2),
        };
    }
}
