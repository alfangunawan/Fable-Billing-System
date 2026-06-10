<?php

namespace Tests\Support;

use App\Models\Order;
use App\Services\Provisioning\ServiceDriver;

class FakeDriver implements ServiceDriver
{
    public static array $calls = [];

    public static bool $failCreate = false;

    public static function reset(): void
    {
        static::$calls = [];
        static::$failCreate = false;
    }

    public function name(): string
    {
        return 'Fake';
    }

    public function testConnection(): void
    {
    }

    public function create(Order $order): array
    {
        static::$calls[] = ['create', $order->id];

        if (static::$failCreate) {
            throw new \App\Services\Provisioning\ProvisioningException('Fake failure');
        }

        return ['external_id' => '999', 'external_user_id' => '55', 'data' => ['identifier' => 'abc123']];
    }

    public function suspend(Order $order): void
    {
        static::$calls[] = ['suspend', $order->id];
    }

    public function unsuspend(Order $order): void
    {
        static::$calls[] = ['unsuspend', $order->id];
    }

    public function terminate(Order $order): void
    {
        static::$calls[] = ['terminate', $order->id];
    }
}
