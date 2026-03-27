<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RenderService
{
    private function client(): PendingRequest
    {
        $apiKey = (string) config('services.render.api_key');

        if ($apiKey === '') {
            throw new RuntimeException('Render API key is not configured.');
        }

        return Http::baseUrl('https://api.render.com')
            ->acceptJson()
            ->withToken($apiKey);
    }

    public function createDeploy(string $serviceId): array
    {
        if ($serviceId === '') {
            throw new RuntimeException('Render service id is required.');
        }

        $response = $this->client()
            ->withHeaders(['Content-Type' => 'application/json'])
            ->withBody('{}', 'application/json')
            ->post('/v1/services/'.rawurlencode($serviceId).'/deploys')
            ->throw();

        $payload = $response->json();
        if (is_array($payload)) {
            return $payload;
        }

        // Some Render responses may return empty/no JSON body on accepted deploy trigger.
        // Try to recover deploy id from Location header if available.
        $deployId = '';
        $location = (string) $response->header('Location', '');
        if ($location !== '' && preg_match('~/deploys/([^/?]+)~', $location, $matches) === 1) {
            $deployId = (string) ($matches[1] ?? '');
        }

        return [
            'id' => $deployId,
            'status' => 'created',
            'trigger' => 'api',
        ];
    }

    public function listOwners(): array
    {
        $response = $this->client()
            ->get('/v1/owners')
            ->throw()
            ->json();

        $items = is_array($response) ? $response : ($response['owners'] ?? []);

        return collect($items)
            ->map(function (array $owner) {
                return [
                    'id' => (string) ($owner['id'] ?? ''),
                    'name' => (string) ($owner['name'] ?? ($owner['email'] ?? ($owner['id'] ?? 'Unknown'))),
                ];
            })
            ->filter(fn (array $owner) => $owner['id'] !== '')
            ->values()
            ->all();
    }

    public function createWebService(
        string $ownerId,
        string $name,
        string $repositoryUrl,
        string $branch,
        string $runtime,
        string $region,
        string $plan,
        string $buildCommand,
        string $startCommand
    ): array {
        if ($ownerId === '') {
            throw new RuntimeException('Render owner id is required to create a service.');
        }
        if ($name === '' || $repositoryUrl === '' || $branch === '') {
            throw new RuntimeException('Service name, repository URL, and branch are required.');
        }

        $normalizedRuntime = strtolower(trim($runtime)) ?: 'docker';
        if ($normalizedRuntime === 'php') {
            $normalizedRuntime = 'docker';
        }

        $payload = [
            'type' => 'web_service',
            'ownerId' => $ownerId,
            'name' => $name,
            'repo' => $repositoryUrl,
            'branch' => $branch,
            'autoDeploy' => 'yes',
            'serviceDetails' => [
                'runtime' => $normalizedRuntime,
                'region' => $region,
                'plan' => $plan,
                'buildCommand' => $buildCommand,
                'startCommand' => $startCommand,
                'envVars' => [
                    ['key' => 'APP_ENV', 'value' => 'production'],
                    ['key' => 'APP_DEBUG', 'value' => 'false'],
                ],
            ],
        ];

        return $this->client()
            ->post('/v1/services', $payload)
            ->throw()
            ->json();
    }

    public function getDeploy(string $serviceId, string $deployId): array
    {
        if ($serviceId === '' || $deployId === '') {
            throw new RuntimeException('Render service id and deploy id are required.');
        }

        return $this->client()
            ->get('/v1/services/'.rawurlencode($serviceId).'/deploys/'.rawurlencode($deployId))
            ->throw()
            ->json();
    }
}
