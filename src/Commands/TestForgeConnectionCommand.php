<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Commands;

use Ddr\ForgeTestBranches\Commands\Concerns\ResolvesForgeDependencies;
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeClient;
use Illuminate\Console\Command;
use Saloon\Exceptions\Request\RequestException;
use Throwable;

class TestForgeConnectionCommand extends Command
{
    use ResolvesForgeDependencies;

    /** @var array<int, string> */
    private const array TOKEN_CAUSES = [
        'Invalid FORGE_API_TOKEN',
        'Token was revoked or expired',
        'Token was created for the deprecated v1 API',
        'Token is missing required scopes',
    ];

    /** @var array<int, array<int, string>> */
    private const array CAUSES_BY_STATUS = [
        401 => self::TOKEN_CAUSES,
        403 => self::TOKEN_CAUSES,
        404 => [
            'Invalid FORGE_ORGANIZATION or FORGE_SERVER_ID',
            'Server does not belong to this organization',
            'Server was deleted from Forge',
        ],
        429 => [
            'Rate limit exceeded (60 requests/minute per token)',
            'Wait a minute and try again',
        ],
    ];

    protected $signature = 'forge-test-branches:test-connection';

    protected $description = 'Test Forge API connection and credentials';

    public function handle(): int
    {
        $this->info('Testing Forge API connection...');
        $this->newLine();

        $forge = $this->resolveOrFail(ForgeClient::class);

        if ($forge === null) {
            return self::FAILURE;
        }

        $this->printConfiguration();

        try {
            $this->testServerAccess($forge);
            $this->testDatabaseAccess($forge);
            $this->testDatabaseUserAccess($forge);

            $this->info('<fg=green>All tests passed! Forge API is accessible.</>');

            return self::SUCCESS;
        } catch (RequestException $exception) {
            $this->reportFailure($exception, self::CAUSES_BY_STATUS[$exception->getStatus()] ?? []);

            return self::FAILURE;
        } catch (Throwable $throwable) {
            $this->reportFailure($throwable, []);

            return self::FAILURE;
        }
    }

    protected function printConfiguration(): void
    {
        $organization = config('forge-test-branches.organization');
        $serverId = config('forge-test-branches.server_id');
        $token = config()->string('forge-test-branches.forge_api_token');
        $repository = config('forge-test-branches.git.repository');

        $this->line("Organization: <fg=yellow>{$organization}</>");
        $this->line("Server ID: <fg=yellow>{$serverId}</>");
        $this->line('Token: <fg=yellow>' . str($token)->substr(0, 10) . '...</>');
        $this->line("Repository: <fg=yellow>{$repository}</>");
        $this->newLine();
    }

    protected function testServerAccess(ForgeClient $forge): void
    {
        $serverId = (int) config('forge-test-branches.server_id');

        $this->info('1. Testing server access...');
        $sites = $forge->sites()->list($serverId);
        $this->line('   <fg=green>✓</> Found ' . count($sites) . ' sites on server');
        $this->newLine();
    }

    protected function testDatabaseAccess(ForgeClient $forge): void
    {
        $serverId = (int) config('forge-test-branches.server_id');

        $this->info('2. Testing database access...');
        $databases = $forge->databases()->list($serverId);
        $this->line('   <fg=green>✓</> Found ' . count($databases) . ' databases');
        $this->newLine();
    }

    protected function testDatabaseUserAccess(ForgeClient $forge): void
    {
        $serverId = (int) config('forge-test-branches.server_id');

        $this->info('3. Testing database users access...');
        $users = $forge->databaseUsers()->list($serverId);
        $this->line('   <fg=green>✓</> Found ' . count($users) . ' database users');
        $this->newLine();
    }

    /** @param array<int, string> $possibleCauses */
    protected function reportFailure(Throwable $throwable, array $possibleCauses): void
    {
        $this->error('Connection failed!');
        $this->newLine();
        $this->line("Error: <fg=red>{$throwable->getMessage()}</>");
        $this->newLine();

        if ($possibleCauses === []) {
            return;
        }

        $this->warn('Possible causes:');

        foreach ($possibleCauses as $possibleCause) {
            $this->line("  • {$possibleCause}");
        }
    }
}
