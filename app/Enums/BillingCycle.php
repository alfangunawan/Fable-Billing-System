<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case SemiAnnual = 'semi_annual';
    case Annual = 'annual';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::Quarterly => 'Quarterly (3 months)',
            self::SemiAnnual => 'Semi-Annual (6 months)',
            self::Annual => 'Annual',
            self::OneTime => 'One-Time',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Monthly => '/mo',
            self::Quarterly => '/3mo',
            self::SemiAnnual => '/6mo',
            self::Annual => '/yr',
            self::OneTime => 'once',
        };
    }

    public function extend(Carbon $from): ?Carbon
    {
        return match ($this) {
            self::Monthly => $from->copy()->addMonth(),
            self::Quarterly => $from->copy()->addMonths(3),
            self::SemiAnnual => $from->copy()->addMonths(6),
            self::Annual => $from->copy()->addYear(),
            self::OneTime => null,
        };
    }

    public function isRecurring(): bool
    {
        return $this !== self::OneTime;
    }
}
