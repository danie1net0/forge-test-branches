<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class BranchSanitizer
{
    public function sanitize(string $branch): string
    {
        return str($branch)
            ->replaceMatches('/[^a-zA-Z0-9]+/', '-')
            ->trim('-')
            ->substr(0, 63)
            ->lower()
            ->toString();
    }
}
