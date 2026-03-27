<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class VercelService
{
    private function client(): PendingRequest
    {
        $token = (string) config('services.vercel.token');

        if ($token === '') {
            throw new RuntimeException('Vercel token is not configured.');
        }

        return Http::baseUrl('https://api.vercel.com')
            ->acceptJson()
            ->withToken($token);
    }

    public function createDeployment(
        string $repositoryFullName,
        int $repositoryId,
        string $branch,
        string $projectName,
        ?string $teamId = null,
        string $target = 'staging'
    ): array {
        if ($projectName === '') {
            throw new RuntimeException('Vercel project name is required.');
        }

        $query = [];
        $resolvedTeamId = $teamId ?: (string) config('services.vercel.team_id');
        if ($resolvedTeamId !== '') {
            $query['teamId'] = $resolvedTeamId;
        }

        $payload = [
            'name' => $projectName,
            'target' => $target,
            'gitSource' => [
                'type' => 'github',
                'repo' => $repositoryFullName,
                'repoId' => $repositoryId,
                'ref' => $branch,
            ],
        ];

        $client = $this->client();
        if ($query !== []) {
            $client = $client->withQueryParameters($query);
        }

        return $client
            ->post('/v13/deployments', $payload + ['project' => $projectName])
            ->throw()
            ->json();
    }

    public function getDeployment(string $deploymentId, ?string $teamId = null): array
    {
        $query = [];
        $resolvedTeamId = $teamId ?: (string) config('services.vercel.team_id');
        if ($resolvedTeamId !== '') {
            $query['teamId'] = $resolvedTeamId;
        }

        $client = $this->client();
        if ($query !== []) {
            $client = $client->withQueryParameters($query);
        }

        return $client
            ->get('/v13/deployments/'.rawurlencode($deploymentId))
            ->throw()
            ->json();
    }
}
