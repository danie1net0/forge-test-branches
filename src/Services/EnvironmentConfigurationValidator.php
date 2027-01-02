<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Ddr\ForgeTestBranches\Exceptions\ConfigurationException;
use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class EnvironmentConfigurationValidator
{
    /** @var array<int, string> */
    private const array VALID_SITE_TYPES = [
        'laravel', 'symfony', 'statamic', 'wordpress', 'phpmyadmin',
        'php', 'nextjs', 'nuxtjs', 'static-html', 'other', 'custom',
    ];

    /** @var array<int, string> */
    private const array VALID_GIT_PROVIDERS = ['gitlab', 'github', 'bitbucket'];

    public function validate(): void
    {
        $serverId = config('forge-test-branches.server_id');

        if (! is_numeric($serverId) || (int) $serverId <= 0) {
            throw ConfigurationException::missingServerId();
        }

        $projectType = (string) config('forge-test-branches.site.project_type');

        if (! in_array($projectType, self::VALID_SITE_TYPES, true)) {
            throw ConfigurationException::invalidProjectType($projectType);
        }

        $gitProvider = (string) config('forge-test-branches.git.provider');

        if (! in_array($gitProvider, self::VALID_GIT_PROVIDERS, true)) {
            throw ConfigurationException::invalidGitProvider($gitProvider);
        }

        $repository = config('forge-test-branches.git.repository');

        if (! is_string($repository) || $repository === '') {
            throw ConfigurationException::missingRepository();
        }
    }
}
