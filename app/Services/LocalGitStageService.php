<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class LocalGitStageService
{
    public function isConfigured(?string $path = null): bool
    {
        if (! is_string($path) || $path === '') {
            $path = config('services.github.editor_clone_path');
        }

        return is_string($path) && $path !== '' && is_dir($path) && is_dir($path.'/.git');
    }

    /**
     * @param  array<int, array{path: string, content: string}>  $files
     * @return array{git_status_short: string}
     */
    public function stageFiles(string $cloneRoot, string $repositoryFullName, string $branch, array $files): array
    {
        if ($files === []) {
            throw new RuntimeException('No files to stage.');
        }

        $cloneRoot = rtrim($cloneRoot, '/');
        $rootReal = realpath($cloneRoot);
        if ($rootReal === false) {
            throw new RuntimeException('Editor clone path is not accessible.');
        }

        if (! $this->originMatches($rootReal, $repositoryFullName)) {
            throw new RuntimeException('Local clone origin does not match this project repository.');
        }

        $fetch = Process::path($rootReal)->run(['git', 'fetch', 'origin', $branch]);
        if (! $fetch->successful()) {
            throw new RuntimeException('git fetch failed: '.trim($fetch->errorOutput() ?: $fetch->output()));
        }

        $checkout = Process::path($rootReal)->run(['git', 'checkout', $branch]);
        if (! $checkout->successful()) {
            throw new RuntimeException('git checkout failed: '.trim($checkout->errorOutput() ?: $checkout->output()));
        }

        $paths = [];
        foreach ($files as $file) {
            $rel = (string) ($file['path'] ?? '');
            $content = (string) ($file['content'] ?? '');
            if ($rel === '' || str_contains($rel, '..') || str_starts_with($rel, '/')) {
                throw new RuntimeException("Invalid path: {$rel}");
            }
            $rel = str_replace('\\', '/', $rel);
            $full = $rootReal.'/'.$rel;
            $dir = dirname($full);
            if (! is_dir($dir)) {
                if (! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                    throw new RuntimeException("Cannot create directory: {$dir}");
                }
            }
            if (file_put_contents($full, $content) === false) {
                throw new RuntimeException("Cannot write file: {$rel}");
            }
            $realFile = realpath($full);
            if ($realFile === false) {
                throw new RuntimeException("Cannot resolve path: {$rel}");
            }
            $prefix = $rootReal.'/';
            if ($realFile !== $rootReal && ! str_starts_with($realFile, $prefix)) {
                throw new RuntimeException("Path escapes clone root: {$rel}");
            }
            $paths[] = $rel;
        }

        $add = Process::path($rootReal)->run(array_merge(['git', 'add', '--'], $paths));
        if (! $add->successful()) {
            throw new RuntimeException('git add failed: '.trim($add->errorOutput() ?: $add->output()));
        }

        $status = Process::path($rootReal)->run(['git', 'status', '--short', '--branch']);

        return [
            'git_status_short' => trim($status->output()) !== '' ? trim($status->output()) : '(no output)',
        ];
    }

    private function originMatches(string $rootReal, string $repositoryFullName): bool
    {
        $expected = strtolower(trim($repositoryFullName));
        $result = Process::path($rootReal)->run(['git', 'remote', 'get-url', 'origin']);
        if (! $result->successful()) {
            return false;
        }
        $url = trim($result->output());
        if (preg_match('#github\.com[:/]([^/]+/[^./]+)#', $url, $m)) {
            $from = strtolower(rtrim($m[1], '.git'));

            return $from === $expected;
        }

        return false;
    }
}
