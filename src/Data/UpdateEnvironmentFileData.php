<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Data;

use Spatie\LaravelData\Data;

class UpdateEnvironmentFileData extends Data
{
    public function __construct(
        public int $serverId,
        public int $siteId,
        public string $slug,
        public string $databaseName,
        public string $databaseUser,
        public string $databasePassword,
    ) {
    }
}
