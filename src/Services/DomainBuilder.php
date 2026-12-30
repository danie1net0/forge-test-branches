<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class DomainBuilder
{
    public function build(string $branchSlug): string
    {
        $pattern = config('forge-test-branches.domain.pattern');
        $base = config('forge-test-branches.domain.base');

        return str($pattern)->replace(['{branch}', '{base}'], [$branchSlug, $base])->toString();
    }

    public function extractSlugFromDomain(string $domain): ?string
    {
        $pattern = config('forge-test-branches.domain.pattern');
        $base = (string) config('forge-test-branches.domain.base');

        if (! str($pattern)->contains('{branch}')) {
            return null;
        }

        $expression = str(preg_quote($pattern, '/'))
            ->replace(['\{branch\}', '\{base\}'], ['(.+)', preg_quote($base, '/')])
            ->wrap('/^', '$/')
            ->toString();

        $slug = str($domain)->match($expression)->toString();

        if ($slug === '') {
            return null;
        }

        return $slug;
    }
}
