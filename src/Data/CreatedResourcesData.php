<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Data;

use Spatie\LaravelData\Data;

/** The resources an interrupted creation had already created on the server. */
class CreatedResourcesData extends Data
{
    public function __construct(
        public int $serverId,
        public ?int $siteId = null,
        public ?int $databaseId = null,
        public ?int $databaseUserId = null,
    ) {
    }
}
