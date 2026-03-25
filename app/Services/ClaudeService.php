<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClaudeService
{
    public function rewriteFile(string $filePath, string $currentContent, string $prompt, string $pageUrl): string
    {
        $apiKey = config('services.anthropic.api_key');
        $model = config('services.anthropic.model');

        if (! $apiKey) {
            throw new RuntimeException('ANTHROPIC_API_KEY is not configured.');
        }

        $systemPrompt = 'You are an expert software engineer. Return only the full updated file content.'
            .' Do not include markdown fences, explanations, or any extra text.';

        $userPrompt = "Page URL: {$pageUrl}\n"
            ."Target file: {$filePath}\n\n"
            ."User request:\n{$prompt}\n\n"
            ."Current file content:\n{$currentContent}\n";

        $response = Http::baseUrl('https://api.anthropic.com')
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])
            ->post('/v1/messages', [
                'model' => $model,
                'max_tokens' => 4096,
                'system' => $systemPrompt,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $userPrompt,
                    ],
                ],
            ])
            ->throw()
            ->json();

        $text = collect($response['content'] ?? [])
            ->firstWhere('type', 'text')['text'] ?? null;

        if (! $text) {
            throw new RuntimeException('Claude did not return text content.');
        }

        return trim($text, "\n");
    }
}
