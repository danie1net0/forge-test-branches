<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Ddr\ForgeTestBranches\Data\{CreateDatabaseData, CreateDatabaseUserData, CreateSiteData, CreatedResourcesData, DatabaseData, DatabaseUserData, DomainData, EnvironmentData, SiteData, UpdateEnvironmentFileData};
use Ddr\ForgeTestBranches\Exceptions\DomainNotFoundException;
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeClient;
use Ddr\ForgeTestBranches\Logger;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\{LazyCollection, Str};
use Throwable;

#[Singleton]
class EnvironmentBuilder
{
    public function __construct(
        protected ForgeClient $forge,
        protected BranchSanitizer $sanitizer,
        protected DomainBuilder $domainBuilder,
        protected DeploymentScriptBuilder $scriptBuilder,
        protected Logger $logger,
        protected EnvironmentConfigurationValidator $configurationValidator,
        protected DatabaseNamer $databaseNamer,
        protected EnvironmentFileUpdater $environmentFileUpdater,
        protected EnvironmentRemover $remover,
    ) {
    }

    public function create(string $branch): EnvironmentData
    {
        $this->configurationValidator->validate();

        $slug = $this->sanitizer->sanitize($branch);
        $domain = $this->domainBuilder->build($slug);
        $serverId = (int) config('forge-test-branches.server_id');

        $this->logger->info('Creating environment', ['branch' => $branch, 'domain' => $domain, 'server_id' => $serverId]);

        $database = null;
        $databaseUser = null;
        $site = null;

        try {
            $database = $this->createDatabase($serverId, $slug);
            $this->forge->databases()->waitForInstallation($serverId, $database->id);
            $this->logger->debug('Database created', ['database' => $database->name]);

            [$databaseUser, $databasePassword] = $this->createDatabaseUser($serverId, $slug, $database);
            $this->forge->databaseUsers()->waitForInstallation($serverId, $databaseUser->id);
            $this->logger->debug('Database user created', ['user' => $databaseUser->name]);

            $site = $this->createSite($serverId, $domain, $branch);
            $this->logger->debug('Site created', ['site_id' => $site->id, 'domain' => $domain]);

            $this->forge->sites()->waitForInstallation($serverId, $site->id);
            $this->logger->debug('Site installed with git repository', ['branch' => $branch]);

            $this->environmentFileUpdater->update(new UpdateEnvironmentFileData(
                serverId: $serverId,
                siteId: $site->id,
                slug: $slug,
                databaseName: $database->name,
                databaseUser: $databaseUser->name,
                databasePassword: $databasePassword,
            ));
            $this->updateDeploymentScript($serverId, $site->id, $branch);

            if (config('forge-test-branches.ssl.enabled') === true) {
                $this->obtainSslCertificate($serverId, $site->id, $domain);
                $this->logger->debug('SSL certificate obtained', ['domain' => $domain]);
            }

            if (config('forge-test-branches.deploy.quick_deploy') === true) {
                $this->forge->sites()->enableQuickDeploy($serverId, $site->id);
            }

            $this->forge->sites()->deploy($serverId, $site->id);
            $this->logger->info('Environment created', ['branch' => $branch, 'domain' => $domain, 'site_id' => $site->id]);
        } catch (Throwable $throwable) {
            $this->logger->error('Environment creation failed, rolling back', ['branch' => $branch, 'error' => $throwable->getMessage()]);
            $this->remover->rollback(new CreatedResourcesData(
                serverId: $serverId,
                siteId: $site?->id,
                databaseId: $database?->id,
                databaseUserId: $databaseUser?->id,
            ));

            throw $throwable;
        }

        return new EnvironmentData(
            branch: $branch,
            slug: $slug,
            domain: $domain,
            serverId: $serverId,
            siteId: $site->id,
            databaseId: $database->id,
            databaseUserId: $databaseUser->id,
        );
    }

    /** @return array<EnvironmentData> */
    public function listAll(): array
    {
        $serverId = (int) config('forge-test-branches.server_id');
        $sites = $this->forge->sites()->list($serverId);

        $environments = [];

        foreach ($sites as $site) {
            $slug = $this->domainBuilder->extractSlugFromDomain($site->name);

            if ($slug === null) {
                continue;
            }

            $environments[] = new EnvironmentData(
                branch: $site->repositoryBranch ?? $slug,
                slug: $slug,
                domain: $site->name,
                serverId: $serverId,
                siteId: $site->id,
            );
        }

        $this->logger->debug('Listed environments', ['count' => count($environments)]);

        return $environments;
    }

    public function find(string $branch): ?EnvironmentData
    {
        $slug = $this->sanitizer->sanitize($branch);
        $domain = $this->domainBuilder->build($slug);
        $serverId = (int) config('forge-test-branches.server_id');

        $site = $this->forge->sites()->findByName($serverId, $domain);

        if (! $site instanceof SiteData || $site->isBeingRemoved()) {
            return null;
        }

        $databaseNames = LazyCollection::make($this->databaseNamer->knownNames($slug));
        $database = $databaseNames->map(fn (string $name): ?DatabaseData => $this->forge->databases()->findByName($serverId, $name))->filter()->first();
        $databaseUser = $databaseNames->map(fn (string $name): ?DatabaseUserData => $this->forge->databaseUsers()->findByName($serverId, $name))->filter()->first();

        return new EnvironmentData(
            branch: $branch,
            slug: $slug,
            domain: $domain,
            serverId: $serverId,
            siteId: $site->id,
            databaseId: $database?->id,
            databaseUserId: $databaseUser?->id,
        );
    }

    public function exists(string $branch): bool
    {
        return $this->find($branch) instanceof EnvironmentData;
    }

    public function destroy(EnvironmentData $environment): void
    {
        $this->remover->destroy($environment);
    }

    public function deploy(EnvironmentData $environment): void
    {
        $this->logger->info('Deploy started', ['branch' => $environment->branch, 'domain' => $environment->domain, 'site_id' => $environment->siteId]);

        $this->forge->sites()->deploy($environment->serverId, $environment->siteId);

        $this->logger->info('Deploy triggered', ['branch' => $environment->branch, 'domain' => $environment->domain]);
    }

    protected function createDatabase(int $serverId, string $slug): DatabaseData
    {
        $name = $this->databaseNamer->name($slug);

        return $this->forge->databases()->create(
            $serverId,
            new CreateDatabaseData(name: $name)
        );
    }

    /** @return array{DatabaseUserData, string} */
    protected function createDatabaseUser(int $serverId, string $slug, DatabaseData $database): array
    {
        $username = $this->databaseNamer->name($slug);
        $password = Str::password(32, letters: true, numbers: true, symbols: false, spaces: false);

        $user = $this->forge->databaseUsers()->create(
            $serverId,
            new CreateDatabaseUserData(
                name: $username,
                password: $password,
                databaseIds: [$database->id]
            )
        );

        $credentials = [];
        $credentials[] = $user;
        $credentials[] = $password;

        return $credentials;
    }

    protected function createSite(int $serverId, string $domain, string $branch): SiteData
    {
        return $this->forge->sites()->create(
            $serverId,
            new CreateSiteData(
                name: $domain,
                type: config()->string('forge-test-branches.site.project_type'),
                webDirectory: (string) config('forge-test-branches.site.directory'),
                isIsolated: (bool) config('forge-test-branches.site.isolated'),
                phpVersion: (string) config('forge-test-branches.site.php_version'),
                sourceControlProvider: config()->string('forge-test-branches.git.provider'),
                repository: config()->string('forge-test-branches.git.repository'),
                branch: $branch,
                installComposerDependencies: true,
                zeroDowntimeDeployments: (bool) config('forge-test-branches.site.zero_downtime_deployments'),
            )
        );
    }

    protected function updateDeploymentScript(int $serverId, int $siteId, string $branch): void
    {
        $script = $this->scriptBuilder->build($branch);
        $this->forge->sites()->updateDeploymentScript($serverId, $siteId, $script);
    }

    protected function obtainSslCertificate(int $serverId, int $siteId, string $domain): void
    {
        $domainRecord = $this->forge->domains()->findByName($serverId, $siteId, $domain);

        if (! $domainRecord instanceof DomainData) {
            throw DomainNotFoundException::onSite($domain);
        }

        $this->forge->domains()->waitForEnabled($serverId, $siteId, $domainRecord->id);

        $verificationMethod = config('forge-test-branches.ssl.verification_method') ?? 'http-01';
        $keyType = config('forge-test-branches.ssl.key_type') ?? 'ecdsa';
        $certificate = $this->forge->domains()->obtainLetsEncryptCertificate($serverId, $siteId, $domainRecord->id, $verificationMethod, $keyType);
        $this->forge->domains()->waitForCertificateActivation($serverId, $siteId, $domainRecord->id, $certificate->id);
    }
}
