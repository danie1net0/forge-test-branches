<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches;

use Spatie\LaravelPackageTools\{Package, PackageServiceProvider};
use Ddr\ForgeTestBranches\Commands\{CreateComposerAuthCommand, CreateEnvironmentCommand, DeployEnvironmentCommand, DestroyEnvironmentCommand, InstallCommand, ListEnvironmentsCommand, TestForgeConnectionCommand, UpdateDeployScriptCommand};

class ForgeTestBranchesServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('forge-test-branches')
            ->hasConfigFile()
            ->hasCommands([
                InstallCommand::class,
                CreateEnvironmentCommand::class,
                DestroyEnvironmentCommand::class,
                DeployEnvironmentCommand::class,
                UpdateDeployScriptCommand::class,
                CreateComposerAuthCommand::class,
                TestForgeConnectionCommand::class,
                ListEnvironmentsCommand::class,
            ]);
    }

    public function packageRegistered(): void
    {
        $this->registerLogChannel();
    }

    public function packageBooted(): void
    {
        if (config('forge-test-branches.webhook.enabled') === true) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/webhook.php');
        }
    }

    private function registerLogChannel(): void
    {
        /** @var array<string, mixed> $loggingConfig */
        $loggingConfig = config('forge-test-branches.logging', []);
        $channelName = $loggingConfig['channel'] ?? 'forge-test-branches';

        $this->app->make('config')->set("logging.channels.{$channelName}", [
            'driver' => $loggingConfig['driver'] ?? 'daily',
            'path' => $loggingConfig['path'] ?? storage_path('logs/forge-test-branches.log'),
            'days' => $loggingConfig['days'] ?? 14,
            'level' => $loggingConfig['level'] ?? 'debug',
        ]);
    }
}
