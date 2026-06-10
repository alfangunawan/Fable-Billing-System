<?php

namespace App\Services\Provisioning\Pterodactyl;

use App\Models\Order;
use App\Services\Provisioning\ProvisioningException;
use App\Services\Provisioning\ServiceDriver;
use Illuminate\Support\Str;

class PterodactylDriver implements ServiceDriver
{
    public function name(): string
    {
        return 'Pterodactyl';
    }

    public function testConnection(): void
    {
        (new PterodactylApi)->ping();
    }

    public function create(Order $order): array
    {
        $api = new PterodactylApi;
        $config = $order->package->config ?? [];

        $nestId = (int) data_get($config, 'nest_id');
        $eggId = (int) data_get($config, 'egg_id');

        if (! $nestId || ! $eggId) {
            throw new ProvisioningException("Package [{$order->package->name}] is missing a Pterodactyl nest/egg configuration.");
        }

        $panelUser = $this->resolvePanelUser($api, $order);
        $egg = $api->getEgg($nestId, $eggId);

        $environment = [];
        foreach (data_get($egg, 'relationships.variables.data', []) as $variable) {
            $key = data_get($variable, 'attributes.env_variable');
            $environment[$key] = data_get($config, "environment.{$key}", data_get($variable, 'attributes.default_value'));
        }

        $locationIds = array_map('intval', (array) data_get($config, 'location_ids', []));

        if ($locationIds === []) {
            throw new ProvisioningException("Package [{$order->package->name}] has no deployment locations configured.");
        }

        $server = $api->createServer([
            'name' => $order->name,
            'external_id' => $order->uuid,
            'user' => (int) $panelUser['id'],
            'egg' => $eggId,
            'docker_image' => data_get($config, 'docker_image') ?: data_get($egg, 'docker_image'),
            'startup' => data_get($config, 'startup') ?: data_get($egg, 'startup'),
            'environment' => $environment,
            'limits' => [
                'memory' => (int) data_get($config, 'memory', 1024),
                'swap' => (int) data_get($config, 'swap', 0),
                'disk' => (int) data_get($config, 'disk', 5120),
                'io' => (int) data_get($config, 'io', 500),
                'cpu' => (int) data_get($config, 'cpu', 100),
            ],
            'feature_limits' => [
                'databases' => (int) data_get($config, 'databases', 0),
                'backups' => (int) data_get($config, 'backups', 0),
                'allocations' => (int) data_get($config, 'allocations', 1),
            ],
            'deployment' => [
                'locations' => $locationIds,
                'dedicated_ip' => (bool) data_get($config, 'dedicated_ip', false),
                'port_range' => (array) data_get($config, 'port_range', []),
            ],
            'start_on_completion' => true,
        ]);

        return [
            'external_id' => (string) $server['id'],
            'external_user_id' => (string) $panelUser['id'],
            'data' => [
                'identifier' => $server['identifier'] ?? null,
                'uuid' => $server['uuid'] ?? null,
                'panel_username' => $panelUser['username'] ?? null,
            ],
        ];
    }

    public function suspend(Order $order): void
    {
        (new PterodactylApi)->suspendServer($this->serverId($order));
    }

    public function unsuspend(Order $order): void
    {
        (new PterodactylApi)->unsuspendServer($this->serverId($order));
    }

    public function terminate(Order $order): void
    {
        (new PterodactylApi)->deleteServer($this->serverId($order));
    }

    protected function serverId(Order $order): int
    {
        if (! $order->external_id) {
            throw new ProvisioningException("Order #{$order->id} has no linked Pterodactyl server.");
        }

        return (int) $order->external_id;
    }

    protected function resolvePanelUser(PterodactylApi $api, Order $order): array
    {
        $user = $order->user;

        if ($order->external_user_id) {
            return ['id' => (int) $order->external_user_id, 'username' => null];
        }

        $existing = $api->findUserByEmail($user->email);

        if ($existing) {
            return $existing;
        }

        $username = Str::slug(Str::before($user->email, '@'), '_').'_'.Str::lower(Str::random(4));
        $nameParts = explode(' ', trim($user->name), 2);

        return $api->createUser(
            $user->email,
            $username,
            $nameParts[0] ?: 'Fable',
            $nameParts[1] ?? 'User',
        );
    }
}
