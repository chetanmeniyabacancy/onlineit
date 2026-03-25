<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class LocalBranchSyncService
{
    /**
     * @return array{branch:string,path:string,output:string}
     */
    public function sync(string $path, string $branch): array
    {
        $path = trim($path);
        $branch = trim($branch);

        if ($path === '' || $branch === '') {
            throw new RuntimeException('Path and branch are required for local sync.');
        }

        if (! is_dir($path)) {
            throw new RuntimeException("Path does not exist: {$path}");
        }

        if (! is_dir($path.'/.git')) {
            throw new RuntimeException("Path is not a git repository: {$path}");
        }

        $commands = [
            ['git', '-C', $path, 'fetch', 'origin', $branch],
            ['git', '-C', $path, 'checkout', $branch],
            ['git', '-C', $path, 'pull', 'origin', $branch],
        ];

        $output = '';

        foreach ($commands as $command) {
            $process = new Process($command);
            $process->setTimeout(120);
            $process->run();
            $output .= $process->getOutput().$process->getErrorOutput();

            if (! $process->isSuccessful()) {
                throw new RuntimeException(trim($output) ?: 'Local sync command failed.');
            }
        }

        return [
            'branch' => $branch,
            'path' => $path,
            'output' => trim($output),
        ];
    }
}
