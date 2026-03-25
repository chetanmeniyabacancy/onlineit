<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class JenkinsService
{
    private function baseUrl(): string
    {
        return rtrim((string) config('services.jenkins.url'), '/');
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl() !== '';
    }

    private function client(): PendingRequest
    {
        $baseUrl = $this->baseUrl();

        if ($baseUrl === '') {
            throw new RuntimeException('Jenkins URL is not configured.');
        }

        $client = Http::baseUrl($baseUrl)->acceptJson();

        $username = (string) config('services.jenkins.username');
        $token = (string) config('services.jenkins.api_token');

        if ($username !== '' && $token !== '') {
            $client = $client->withBasicAuth($username, $token);
        }

        return $client;
    }

    private function withCrumb(PendingRequest $client): PendingRequest
    {
        $crumbResponse = $client->get('/crumbIssuer/api/json');

        if (! $crumbResponse->successful()) {
            return $client;
        }

        $field = $crumbResponse->json('crumbRequestField');
        $crumb = $crumbResponse->json('crumb');

        if (! $field || ! $crumb) {
            return $client;
        }

        return $client->withHeaders([$field => $crumb]);
    }

    public function createOrUpdatePipelineJob(string $jobName, string $pipelineScript): void
    {
        $jobName = trim($jobName);

        if ($jobName === '') {
            throw new RuntimeException('Jenkins job name cannot be empty.');
        }

        $xml = $this->pipelineJobXml($pipelineScript);
        $client = $this->client();

        $exists = $client->get('/job/'.rawurlencode($jobName).'/api/json')->successful();
        $clientWithCrumb = $this->withCrumb($client)->withHeaders(['Content-Type' => 'application/xml']);

        if ($exists) {
            $clientWithCrumb
                ->withBody($xml, 'application/xml')
                ->post('/job/'.rawurlencode($jobName).'/config.xml')
                ->throw();

            return;
        }

        $clientWithCrumb
            ->withBody($xml, 'application/xml')
            ->post('/createItem?name='.rawurlencode($jobName))
            ->throw();
    }

    public function triggerBuild(string $jobName): void
    {
        $client = $this->withCrumb($this->client());

        $client->post('/job/'.rawurlencode($jobName).'/build')->throw();
    }

    public function getJobInfo(string $jobName): array
    {
        return $this->client()
            ->get('/job/'.rawurlencode($jobName).'/api/json')
            ->throw()
            ->json();
    }

    public function getBuildInfo(string $jobName, int $buildNumber): array
    {
        return $this->client()
            ->get('/job/'.rawurlencode($jobName).'/'.rawurlencode((string) $buildNumber).'/api/json')
            ->throw()
            ->json();
    }

    public function getBuildConsole(string $jobName, int $buildNumber): string
    {
        return $this->client()
            ->get('/job/'.rawurlencode($jobName).'/'.rawurlencode((string) $buildNumber).'/consoleText')
            ->throw()
            ->body();
    }

    public function sanitizeJobName(string $name): string
    {
        return Str::of($name)->replace('/', '-')->replaceMatches('/[^A-Za-z0-9._-]/', '-')->value();
    }

    private function pipelineJobXml(string $pipelineScript): string
    {
        $escaped = htmlspecialchars($pipelineScript, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return <<<XML
<?xml version='1.1' encoding='UTF-8'?>
<flow-definition plugin="workflow-job">
  <actions/>
  <description>Managed by AI Repo Pipeline Manager</description>
  <keepDependencies>false</keepDependencies>
  <properties/>
  <definition class="org.jenkinsci.plugins.workflow.cps.CpsFlowDefinition" plugin="workflow-cps">
    <script>{$escaped}</script>
    <sandbox>true</sandbox>
  </definition>
  <triggers/>
  <disabled>false</disabled>
</flow-definition>
XML;
    }
}
