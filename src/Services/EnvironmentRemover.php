<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Closure;
use Ddr\ForgeTestBranches\Data\{CreatedResourcesData, EnvironmentData};
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeClient;
use Ddr\ForgeTestBranches\Logger;
use Illuminate\Container\Attributes\Singleton;
use RuntimeException;
use Saloon\Exceptions\Request\Statuses\NotFoundException;
use Throwable;

#[Singleton]
class EnvironmentRemover
{
    public function __construct(
        private readonly ForgeClient $forge,
        private readonly Logger $logger,
    ) {
    }

    public function destroy(EnvironmentData $environment): void
    {
        $this->logger->info('Destroying environment', ['branch' => $environment->branch, 'domain' => $environment->domain, 'site_id' => $environment->siteId]);

        $errors = array_filter([
            $this->deleteSite($environment),
            $this->deleteDatabaseUser($environment),
            $this->deleteDatabase($environment),
        ]);

        if ($errors !== []) {
            throw new RuntimeException('Partial destruction: ' . implode('; ', $errors));
        }

        $this->logger->info('Environment destroyed', ['branch' => $environment->branch, 'domain' => $environment->domain]);
    }

    public function rollback(CreatedResourcesData $resources): void
    {
        if ($resources->siteId !== null) {
            $this->rollbackSite($resources->serverId, $resources->siteId);
        }

        if ($resources->databaseUserId !== null) {
            $this->rollbackDatabaseUser($resources->serverId, $resources->databaseUserId);
        }

        if ($resources->databaseId !== null) {
            $this->rollbackDatabase($resources->serverId, $resources->databaseId);
        }
    }

    private function deleteSite(EnvironmentData $environment): ?string
    {
        return $this->deleteResourceQuietly(
            label: 'Site',
            context: ['site_id' => $environment->siteId],
            delete: function () use ($environment): void {
                $this->forge->sites()->delete($environment->serverId, $environment->siteId);
            },
        );
    }

    private function deleteDatabaseUser(EnvironmentData $environment): ?string
    {
        $databaseUserId = $environment->databaseUserId;

        if ($databaseUserId === null) {
            return null;
        }

        return $this->deleteResourceQuietly(
            label: 'Database user',
            context: ['user_id' => $databaseUserId],
            delete: function () use ($environment, $databaseUserId): void {
                $this->forge->databaseUsers()->delete($environment->serverId, $databaseUserId);
            },
        );
    }

    private function deleteDatabase(EnvironmentData $environment): ?string
    {
        $databaseId = $environment->databaseId;

        if ($databaseId === null) {
            return null;
        }

        return $this->deleteResourceQuietly(
            label: 'Database',
            context: ['database_id' => $databaseId],
            delete: function () use ($environment, $databaseId): void {
                $this->forge->databases()->delete($environment->serverId, $databaseId);
            },
        );
    }

    /**
     * Deletes a resource, tolerating that it may already be gone (404).
     * Returns null on success, or an error message prefixed with the label
     * so the caller can aggregate failures across multiple resources.
     *
     * @param array<string, mixed> $context
     * @param Closure(): void $delete
     */
    private function deleteResourceQuietly(string $label, array $context, Closure $delete): ?string
    {
        try {
            $delete();
        } catch (NotFoundException) {
            $this->logger->debug("{$label} already removed", $context);

            return null;
        } catch (Throwable $throwable) {
            $this->logger->error('Failed to delete ' . str($label)->lower(), [...$context, 'error' => $throwable->getMessage()]);

            return "{$label}: {$throwable->getMessage()}";
        }

        return null;
    }

    private function rollbackSite(int $serverId, int $siteId): void
    {
        try {
            $this->forge->sites()->delete($serverId, $siteId);
            $this->logger->debug('Rollback: site deleted', ['site_id' => $siteId]);
        } catch (Throwable $throwable) {
            $this->logger->error('Rollback: failed to delete site', ['site_id' => $siteId, 'error' => $throwable->getMessage()]);
        }
    }

    private function rollbackDatabaseUser(int $serverId, int $databaseUserId): void
    {
        try {
            $this->forge->databaseUsers()->delete($serverId, $databaseUserId);
            $this->logger->debug('Rollback: database user deleted', ['user_id' => $databaseUserId]);
        } catch (Throwable $throwable) {
            $this->logger->error('Rollback: failed to delete database user', ['user_id' => $databaseUserId, 'error' => $throwable->getMessage()]);
        }
    }

    private function rollbackDatabase(int $serverId, int $databaseId): void
    {
        try {
            $this->forge->databases()->delete($serverId, $databaseId);
            $this->logger->debug('Rollback: database deleted', ['database_id' => $databaseId]);
        } catch (Throwable $throwable) {
            $this->logger->error('Rollback: failed to delete database', ['database_id' => $databaseId, 'error' => $throwable->getMessage()]);
        }
    }
}
