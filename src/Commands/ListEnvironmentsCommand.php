<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Commands;

use Ddr\ForgeTestBranches\Commands\Concerns\ResolvesForgeDependencies;
use Ddr\ForgeTestBranches\Data\EnvironmentData;
use Ddr\ForgeTestBranches\Services\{BranchSanitizer, EnvironmentBuilder, RemoteBranchResolver};
use Illuminate\Console\Command;
use Throwable;

class ListEnvironmentsCommand extends Command
{
    use ResolvesForgeDependencies;

    protected $signature = 'forge-test-branches:list
        {--orphans : Show only orphaned environments (branch no longer exists on remote)}
        {--destroy-orphans : Destroy all orphaned environments}
        {--force : Skip confirmation when destroying orphans}';

    protected $description = 'Lists review environments on the server';

    public function __construct(private readonly BranchSanitizer $branchSanitizer)
    {
        parent::__construct();
    }

    public function handle(RemoteBranchResolver $remoteBranchResolver): int
    {
        $this->info('Fetching review environments...');

        $builder = $this->resolveOrFail(EnvironmentBuilder::class);

        if ($builder === null) {
            return self::FAILURE;
        }

        try {
            $environments = $builder->listAll();
        } catch (Throwable $throwable) {
            $this->error("Error fetching environments: {$throwable->getMessage()}");

            return self::FAILURE;
        }

        if ($environments === []) {
            $this->info('No review environments found.');

            return self::SUCCESS;
        }

        $shouldFilterOrphans = $this->option('orphans') || $this->option('destroy-orphans');
        $remoteBranches = $remoteBranchResolver->resolve();

        if ($remoteBranches === null) {
            $this->warn('Could not fetch remote branches. Showing all environments without status.');
        }

        if ($shouldFilterOrphans && $remoteBranches === null) {
            $this->error('Cannot filter orphans without remote branch data.');

            return self::FAILURE;
        }

        if ($shouldFilterOrphans) {
            $environments = array_filter($environments, fn (EnvironmentData $environment): bool => $this->isOrphan($environment, $remoteBranches));
        }

        if ($environments === []) {
            $this->info('No orphaned environments found.');

            return self::SUCCESS;
        }

        $this->table(['Branch', 'Domain', 'Status', 'Site ID'], $this->buildTableRows($environments, $remoteBranches));

        if (! $this->option('destroy-orphans')) {
            return self::SUCCESS;
        }

        return $this->destroyOrphans($builder, $environments);
    }

    /** @param array<string>|null $remoteBranches */
    private function isOrphan(EnvironmentData $environment, ?array $remoteBranches): bool
    {
        if ($remoteBranches === null || in_array($environment->branch, $remoteBranches, true)) {
            return false;
        }

        return ! collect($remoteBranches)
            ->map($this->branchSanitizer->sanitize(...))
            ->containsStrict($environment->slug);
    }

    /**
     * @param array<EnvironmentData> $environments
     * @param array<string>|null $remoteBranches
     * @return array<array{string, string, string, int}>
     */
    private function buildTableRows(array $environments, ?array $remoteBranches): array
    {
        $rows = [];

        foreach ($environments as $environment) {
            $status = $this->isOrphan($environment, $remoteBranches) ? 'Orphan' : 'Active';

            $rows[] = [$environment->branch, $environment->domain, $status, $environment->siteId];
        }

        return $rows;
    }

    /** @param array<EnvironmentData> $orphans */
    private function destroyOrphans(EnvironmentBuilder $builder, array $orphans): int
    {
        $branchNames = collect($orphans)->implode('branch', ', ');

        if (! $this->option('force') && ! $this->confirm("Destroy " . count($orphans) . " orphaned environment(s)? [{$branchNames}]")) {
            $this->info('Operation cancelled.');

            return self::SUCCESS;
        }

        $hasErrors = false;

        foreach ($orphans as $orphan) {
            $this->info("Destroying environment: {$orphan->branch} ({$orphan->domain})");

            try {
                $fullEnvironment = $builder->find($orphan->branch);

                if (! $fullEnvironment instanceof EnvironmentData) {
                    $this->warn("  Environment not found: {$orphan->branch}");

                    continue;
                }

                $builder->destroy($fullEnvironment);
                $this->info("  Destroyed successfully.");
            } catch (Throwable $throwable) {
                $this->error("  Error: {$throwable->getMessage()}");
                $hasErrors = true;
            }
        }

        if ($hasErrors) {
            return self::FAILURE;
        }

        $this->info('All orphaned environments destroyed.');

        return self::SUCCESS;
    }
}
