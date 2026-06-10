<?php

namespace App\Services\Provisioning;

use App\Models\Order;

interface ServiceDriver
{
    /**
     * Provision the service for an order.
     *
     * @return array{external_id: string, external_user_id?: string, data?: array} identifiers to store on the order
     *
     * @throws ProvisioningException
     */
    public function create(Order $order): array;

    /** @throws ProvisioningException */
    public function suspend(Order $order): void;

    /** @throws ProvisioningException */
    public function unsuspend(Order $order): void;

    /** @throws ProvisioningException */
    public function terminate(Order $order): void;

    /** Human-readable driver name. */
    public function name(): string;

    /** Verify the driver is configured and can reach its backend. */
    public function testConnection(): void;
}
