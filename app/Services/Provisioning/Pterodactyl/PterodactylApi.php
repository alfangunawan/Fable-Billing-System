<?php

namespace App\Services\Provisioning\Pterodactyl;

use App\Models\Setting;
use App\Services\Provisioning\ProvisioningException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class PterodactylApi
{
    protected string $baseUrl;

    protected string $apiKey;

    public function __construct(?string $baseUrl = null, ?string $apiKey = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? (string) Setting::get('pterodactyl.url', ''), '/');
        $this->apiKey = $apiKey ?? (string) Setting::get('pterodactyl.api_key', '');

        if ($this->baseUrl === '' || $this->apiKey === '') {
            throw new ProvisioningException('Pterodactyl panel is not configured. Set the panel URL and API key in admin settings.');
        }
    }

    protected function client(): PendingRequest
    {
        return Http::withToken($this->apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->baseUrl($this->baseUrl.'/api/application');
    }

    protected function handle(Response $response, string $action): array
    {
        if ($response->failed()) {
            $detail = data_get($response->json(), 'errors.0.detail')
                ?? data_get($response->json(), 'errors.0.code')
                ?? $response->reason();

            throw new ProvisioningException("Pterodactyl: failed to {$action} ({$response->status()}): {$detail}");
        }

        return $response->json() ?? [];
    }

    public function findUserByEmail(string $email): ?array
    {
        $result = $this->handle(
            $this->client()->get('/users', ['filter[email]' => $email]),
            'search users'
        );

        return data_get($result, 'data.0.attributes');
    }

    public function createUser(string $email, string $username, string $firstName, string $lastName): array
    {
        $result = $this->handle($this->client()->post('/users', [
            'email' => $email,
            'username' => $username,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]), 'create user');

        return data_get($result, 'attributes');
    }

    public function getEgg(int $nestId, int $eggId): array
    {
        $result = $this->handle(
            $this->client()->get("/nests/{$nestId}/eggs/{$eggId}", ['include' => 'variables']),
            'fetch egg'
        );

        return data_get($result, 'attributes');
    }

    public function createServer(array $payload): array
    {
        $result = $this->handle($this->client()->post('/servers', $payload), 'create server');

        return data_get($result, 'attributes');
    }

    public function suspendServer(int $serverId): void
    {
        $this->handle($this->client()->post("/servers/{$serverId}/suspend"), 'suspend server');
    }

    public function unsuspendServer(int $serverId): void
    {
        $this->handle($this->client()->post("/servers/{$serverId}/unsuspend"), 'unsuspend server');
    }

    public function deleteServer(int $serverId, bool $force = false): void
    {
        $url = $force ? "/servers/{$serverId}/force" : "/servers/{$serverId}";
        $this->handle($this->client()->delete($url), 'delete server');
    }

    public function listLocations(): array
    {
        return data_get($this->handle($this->client()->get('/locations'), 'list locations'), 'data', []);
    }

    public function listNests(): array
    {
        return data_get($this->handle($this->client()->get('/nests'), 'list nests'), 'data', []);
    }

    public function listEggs(int $nestId): array
    {
        return data_get($this->handle(
            $this->client()->get("/nests/{$nestId}/eggs", ['include' => 'variables']),
            'list eggs'
        ), 'data', []);
    }

    public function ping(): void
    {
        $this->handle($this->client()->get('/locations', ['per_page' => 1]), 'connect to panel');
    }
}
