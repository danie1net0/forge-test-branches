<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\Process;

#[Singleton]
class RemoteBranchResolver
{
    /** @return array<string>|null */
    public function resolve(): ?array
    {
        $repository = config('forge-test-branches.git.repository');

        $host = match (config('forge-test-branches.git.provider')) {
            'github' => 'github.com',
            'gitlab' => 'gitlab.com',
            'bitbucket' => 'bitbucket.org',
            default => null,
        };

        if ($host === null) {
            return null;
        }

        $httpsUrl = escapeshellarg("https://{$host}/{$repository}.git");
        $sshUrl = escapeshellarg("git@{$host}:{$repository}.git");

        $result = Process::run("git ls-remote --heads {$httpsUrl}");

        if (! $result->successful()) {
            $result = Process::run("git ls-remote --heads {$sshUrl}");
        }

        if (! $result->successful()) {
            return null;
        }

        return str($result->output())->matchAll('/\trefs\/heads\/(.+)/')->all();
    }
}
