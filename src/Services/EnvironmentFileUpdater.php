<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Ddr\ForgeTestBranches\Data\UpdateEnvironmentFileData;
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeClient;
use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class EnvironmentFileUpdater
{
    public function __construct(
        private readonly ForgeClient $forge,
        private readonly EnvironmentVariablesBuilder $variablesBuilder,
        private readonly EnvironmentFileMerger $merger,
    ) {
    }

    public function update(UpdateEnvironmentFileData $data): void
    {
        $currentFile = $this->forge->sites()->getEnvironmentFile($data->serverId, $data->siteId);

        $variables = [
            'APP_ENV' => 'staging',
            'APP_DEBUG' => 'true',
            'DB_DATABASE' => $data->databaseName,
            'DB_USERNAME' => $data->databaseUser,
            'DB_PASSWORD' => $data->databasePassword,
            ...$this->variablesBuilder->build($data->slug),
        ];

        $this->forge->sites()->updateEnvironmentFile($data->serverId, $data->siteId, $this->merger->merge($currentFile, $variables));

        // The write above is asynchronous (202): confirm it actually landed
        // before the deploy script runs and reads the file.
        $this->forge->sites()->waitForEnvironmentFileContaining($data->serverId, $data->siteId, "DB_DATABASE={$data->databaseName}");
    }
}
