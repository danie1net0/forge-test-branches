<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\{CertificateData, CreateDatabaseData, CreateDatabaseUserData, CreateSiteData, DatabaseData, DatabaseUserData, DomainData, EnvironmentData, SiteData};
use Ddr\ForgeTestBranches\Exceptions\ConfigurationException;
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeClient;
use Ddr\ForgeTestBranches\Integrations\Forge\Resources\{DatabaseResource, DatabaseUserResource, DomainResource, SiteResource};
use Ddr\ForgeTestBranches\Logger;
use Ddr\ForgeTestBranches\Services\{BranchSanitizer, DatabaseNamer, DeploymentScriptBuilder, DomainBuilder, EnvironmentBuilder, EnvironmentConfigurationValidator, EnvironmentFileMerger, EnvironmentFileUpdater, EnvironmentRemover, EnvironmentVariablesBuilder};
use Ddr\ForgeTestBranches\Tests\Support\RecordingLogger;
use Mockery\MockInterface;

beforeEach(function (): void {
    config([
        'forge-test-branches.server_id' => 12345,
        'forge-test-branches.domain.base' => 'review.example.com',
        'forge-test-branches.domain.pattern' => '{branch}.{base}',
        'forge-test-branches.database.prefix' => 'review_',
        'forge-test-branches.site.project_type' => 'laravel',
        'forge-test-branches.site.directory' => '/public',
        'forge-test-branches.site.isolated' => false,
        'forge-test-branches.site.php_version' => 'php84',
        'forge-test-branches.site.zero_downtime_deployments' => false,
        'forge-test-branches.git.provider' => 'gitlab',
        'forge-test-branches.git.repository' => 'user/repo',
        'forge-test-branches.deploy.script' => null,
        'forge-test-branches.deploy.quick_deploy' => true,
        'forge-test-branches.ssl.enabled' => false,
        'forge-test-branches.ssl.verification_method' => 'http-01',
        'forge-test-branches.ssl.key_type' => 'ecdsa',
        'forge-test-branches.env_variables' => [],
    ]);
});

function makeSiteData(int $id, string $name, string $status = 'installed', ?string $repositoryBranch = 'main'): SiteData
{
    return new SiteData(
        id: $id,
        serverId: 12345,
        name: $name,
        status: $status,
        repositoryProvider: 'gitlab',
        repositoryUrl: 'user/repo',
        repositoryBranch: $repositoryBranch,
        repositoryStatus: 'installed',
    );
}

function makeDatabaseData(int $id, string $name, string $status = 'installed'): DatabaseData
{
    return new DatabaseData(id: $id, serverId: 12345, name: $name, status: $status, createdAt: '2025-07-29T09:00:00Z');
}

function makeDatabaseUserData(int $id, string $name, string $status = 'installed'): DatabaseUserData
{
    return new DatabaseUserData(id: $id, serverId: 12345, name: $name, status: $status, createdAt: '2025-07-29T09:00:00Z');
}

function makeEnvironmentBuilder(ForgeClient $forgeClient, Logger $logger = new RecordingLogger()): EnvironmentBuilder
{
    return new EnvironmentBuilder(
        $forgeClient,
        new BranchSanitizer(),
        new DomainBuilder(),
        new DeploymentScriptBuilder(),
        $logger,
        new EnvironmentConfigurationValidator(),
        new DatabaseNamer(),
        new EnvironmentFileUpdater($forgeClient, new EnvironmentVariablesBuilder(), new EnvironmentFileMerger()),
        new EnvironmentRemover($forgeClient, $logger),
    );
}

/**
 * @param array{forge: ForgeClient&MockInterface, sites: SiteResource&MockInterface, domains: DomainResource&MockInterface, databases: DatabaseResource&MockInterface, databaseUsers: DatabaseUserResource&MockInterface} $mocks
 */
function expectEnvironmentCreation(array $mocks, string $databaseName, string $domain, string $currentEnvironment = "APP_NAME=Laravel\nAPP_ENV=local"): stdClass
{
    $recorder = new stdClass();
    $recorder->calls = [];
    $recorder->database = null;
    $recorder->databaseUser = null;
    $recorder->site = null;
    $recorder->environment = null;
    $recorder->script = null;

    $record = (fn (string $call, mixed $result): Closure => function () use ($recorder, $call, $result): mixed {
        $recorder->calls[] = $call;

        return $result;
    });

    $mocks['databases']->shouldReceive('create')
        ->once()
        ->withArgs(function (int $serverId, CreateDatabaseData $data) use ($recorder): bool {
            $recorder->database = $data;

            return $serverId === 12345;
        })
        ->andReturnUsing($record('databases.create', makeDatabaseData(1, $databaseName, 'installing')));

    $mocks['databases']->shouldReceive('waitForInstallation')
        ->once()
        ->with(12345, 1)
        ->andReturnUsing($record('databases.wait', makeDatabaseData(1, $databaseName)));

    $mocks['databaseUsers']->shouldReceive('create')
        ->once()
        ->withArgs(function (int $serverId, CreateDatabaseUserData $data) use ($recorder): bool {
            $recorder->databaseUser = $data;

            return $serverId === 12345;
        })
        ->andReturnUsing($record('databaseUsers.create', makeDatabaseUserData(2, $databaseName, 'installing')));

    $mocks['databaseUsers']->shouldReceive('waitForInstallation')
        ->once()
        ->with(12345, 2)
        ->andReturnUsing($record('databaseUsers.wait', makeDatabaseUserData(2, $databaseName)));

    $mocks['sites']->shouldReceive('create')
        ->once()
        ->withArgs(function (int $serverId, CreateSiteData $data) use ($recorder): bool {
            $recorder->site = $data;

            return $serverId === 12345;
        })
        ->andReturnUsing($record('sites.create', makeSiteData(100, $domain, 'creating')));

    $mocks['sites']->shouldReceive('waitForInstallation')
        ->once()
        ->with(12345, 100)
        ->andReturnUsing($record('sites.wait', makeSiteData(100, $domain)));

    $mocks['sites']->shouldReceive('getEnvironmentFile')
        ->once()
        ->with(12345, 100)
        ->andReturnUsing($record('sites.getEnvironmentFile', $currentEnvironment));

    $mocks['sites']->shouldReceive('updateEnvironmentFile')
        ->once()
        ->withArgs(function (int $serverId, int $siteId, string $content) use ($recorder): bool {
            $recorder->environment = $content;

            return $siteId === 100;
        })
        ->andReturnUsing($record('sites.updateEnvironmentFile', null));

    $mocks['sites']->shouldReceive('waitForEnvironmentFileContaining')
        ->once()
        ->with(12345, 100, "DB_DATABASE={$databaseName}")
        ->andReturnUsing($record('sites.waitForEnvironmentFileContaining', "DB_DATABASE={$databaseName}"));

    $mocks['sites']->shouldReceive('updateDeploymentScript')
        ->once()
        ->withArgs(function (int $serverId, int $siteId, string $content) use ($recorder): bool {
            $recorder->script = $content;

            return $siteId === 100;
        })
        ->andReturnUsing($record('sites.updateDeploymentScript', null));

    $mocks['sites']->shouldReceive('deploy')
        ->once()
        ->with(12345, 100)
        ->andReturnUsing($record('sites.deploy', null));

    if (config('forge-test-branches.deploy.quick_deploy') !== true) {
        $mocks['sites']->shouldNotReceive('enableQuickDeploy');

        return $recorder;
    }

    $mocks['sites']->shouldReceive('enableQuickDeploy')
        ->once()
        ->with(12345, 100)
        ->andReturnUsing($record('sites.enableQuickDeploy', null));

    return $recorder;
}

/**
 * @param array{forge: ForgeClient&MockInterface, sites: SiteResource&MockInterface, domains: DomainResource&MockInterface, databases: DatabaseResource&MockInterface, databaseUsers: DatabaseUserResource&MockInterface} $mocks
 */
function expectFailedSiteInstallation(array $mocks): void
{
    $mocks['databases']->shouldReceive('create', 'waitForInstallation')->once()->andReturn(makeDatabaseData(1, 'review_feat_login'));
    $mocks['databaseUsers']->shouldReceive('create', 'waitForInstallation')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_login'));
    $mocks['sites']->shouldReceive('create')->once()->andReturn(makeSiteData(100, 'feat-login.review.example.com'));
    $mocks['sites']->shouldReceive('waitForInstallation')->once()->andThrow(new RuntimeException('Site installation failed'));
}

test('creates a complete environment', function (): void {
    $mocks = makeForgeMocks();
    $recorder = expectEnvironmentCreation($mocks, 'review_feat_hu_123', 'feat-hu-123.review.example.com');

    $environment = makeEnvironmentBuilder($mocks['forge'])->create('feat/hu-123');

    expect($environment)->toBeInstanceOf(EnvironmentData::class)
        ->branch->toBe('feat/hu-123')
        ->slug->toBe('feat-hu-123')
        ->domain->toBe('feat-hu-123.review.example.com')
        ->serverId->toBe(12345)
        ->siteId->toBe(100)
        ->databaseId->toBe(1)
        ->databaseUserId->toBe(2)
        ->and($recorder->calls)->toBe([
            'databases.create',
            'databases.wait',
            'databaseUsers.create',
            'databaseUsers.wait',
            'sites.create',
            'sites.wait',
            'sites.getEnvironmentFile',
            'sites.updateEnvironmentFile',
            'sites.waitForEnvironmentFileContaining',
            'sites.updateDeploymentScript',
            'sites.enableQuickDeploy',
            'sites.deploy',
        ]);
});

test('creates the site with repository, branch, composer dependencies and zero-downtime off', function (): void {
    config(['forge-test-branches.site.isolated' => true]);

    $mocks = makeForgeMocks();
    $recorder = expectEnvironmentCreation($mocks, 'review_feat_repo', 'feat-repo.review.example.com');

    makeEnvironmentBuilder($mocks['forge'])->create('feat/repo');

    expect($recorder->site->toArray())->toBe([
        'name' => 'feat-repo.review.example.com',
        'type' => 'laravel',
        'domain_mode' => 'custom',
        'www_redirect_type' => 'none',
        'allow_wildcard_subdomains' => false,
        'web_directory' => '/public',
        'is_isolated' => true,
        'php_version' => 'php84',
        'source_control_provider' => 'gitlab',
        'repository' => 'user/repo',
        'branch' => 'feat/repo',
        'install_composer_dependencies' => true,
        'zero_downtime_deployments' => false,
    ]);
});

test('finds an existing environment through the Forge API', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('findByName')
        ->once()
        ->with(12345, 'feat-hu-456.review.example.com')
        ->andReturn(makeSiteData(200, 'feat-hu-456.review.example.com'));

    $mocks['databases']->shouldReceive('findByName')
        ->once()
        ->with(12345, 'review_feat_hu_456')
        ->andReturn(makeDatabaseData(10, 'review_feat_hu_456'));

    $mocks['databaseUsers']->shouldReceive('findByName')
        ->once()
        ->with(12345, 'review_feat_hu_456')
        ->andReturn(makeDatabaseUserData(20, 'review_feat_hu_456'));

    $environment = makeEnvironmentBuilder($mocks['forge'])->find('feat/hu-456');

    expect($environment)->not->toBeNull()
        ->branch->toBe('feat/hu-456')
        ->siteId->toBe(200)
        ->databaseId->toBe(10)
        ->databaseUserId->toBe(20);
});

test('finds the database of an environment created by an older version with a long prefix', function (): void {
    config(['forge-test-branches.database.prefix' => 'review_environment_ofapp_']);

    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('findByName')->once()->andReturn(makeSiteData(100, 'feat-login.review.example.com'));
    $mocks['databases']->shouldReceive('findByName')->once()->with(12345, 'review_environment_ofapp_ec2429')->andReturnNull();
    $mocks['databases']->shouldReceive('findByName')->once()->with(12345, 'review_environment_ofapp__ec2429')->andReturn(makeDatabaseData(1, 'review_environment_ofapp__ec2429'));
    $mocks['databaseUsers']->shouldReceive('findByName')->once()->with(12345, 'review_environment_ofapp_ec2429')->andReturnNull();
    $mocks['databaseUsers']->shouldReceive('findByName')->once()->with(12345, 'review_environment_ofapp__ec2429')->andReturn(makeDatabaseUserData(2, 'review_environment_ofapp__ec2429'));

    expect(makeEnvironmentBuilder($mocks['forge'])->find('feat/login'))
        ->databaseId->toBe(1)
        ->databaseUserId->toBe(2);
});

test('looks for the older name only when the current one is not found', function (): void {
    config(['forge-test-branches.database.prefix' => 'review_environment_ofapp_']);

    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('findByName')->once()->andReturn(makeSiteData(100, 'feat-login.review.example.com'));
    $mocks['databases']->shouldReceive('findByName')->once()->with(12345, 'review_environment_ofapp_ec2429')->andReturn(makeDatabaseData(1, 'review_environment_ofapp_ec2429'));
    $mocks['databaseUsers']->shouldReceive('findByName')->once()->with(12345, 'review_environment_ofapp_ec2429')->andReturn(makeDatabaseUserData(2, 'review_environment_ofapp_ec2429'));

    expect(makeEnvironmentBuilder($mocks['forge'])->find('feat/login'))
        ->databaseId->toBe(1)
        ->databaseUserId->toBe(2);
});

test('returns null when the site does not exist', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('findByName')
        ->once()
        ->with(12345, 'feat-nonexistent.review.example.com')
        ->andReturnNull();

    expect(makeEnvironmentBuilder($mocks['forge'])->find('feat/nonexistent'))->toBeNull();
});

test('returns null when the site is being removed', function (string $status): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('findByName')
        ->once()
        ->with(12345, 'feat-removing.review.example.com')
        ->andReturn(makeSiteData(200, 'feat-removing.review.example.com', $status));

    expect(makeEnvironmentBuilder($mocks['forge'])->find('feat/removing'))->toBeNull();
})->with([
    'being removed' => ['removing'],
    'being uninstalled' => ['uninstalling'],
]);

test('tells that an environment exists', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('findByName')
        ->once()
        ->with(12345, 'feat-exists.review.example.com')
        ->andReturn(makeSiteData(100, 'feat-exists.review.example.com'));
    $mocks['databases']->shouldReceive('findByName')->andReturnNull();
    $mocks['databaseUsers']->shouldReceive('findByName')->andReturnNull();

    expect(makeEnvironmentBuilder($mocks['forge'])->exists('feat/exists'))->toBeTrue();
});

test('tells that an environment does not exist', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('findByName')->once()->andReturnNull();

    expect(makeEnvironmentBuilder($mocks['forge'])->exists('feat/not-exists'))->toBeFalse();
});

test('deploys an existing environment', function (): void {
    $environment = makeEnvironmentData('feat/hu-789', 300);

    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('deploy')->once()->with(12345, 300);

    makeEnvironmentBuilder($mocks['forge'])->deploy($environment);
});

test('creates the database user with the expected data', function (): void {
    $mocks = makeForgeMocks();
    $recorder = expectEnvironmentCreation($mocks, 'review_feat_test', 'feat-test.review.example.com');

    makeEnvironmentBuilder($mocks['forge'])->create('feat/test');

    $capturedData = $recorder->databaseUser->toArray();

    expect($capturedData)
        ->toHaveKeys(['name', 'password', 'database_ids'])
        ->and($capturedData['name'])->toBe('review_feat_test')
        ->and($capturedData['password'])->toMatch('/^[a-zA-Z0-9]+$/')
        ->toMatch('/[a-zA-Z]/')
        ->toMatch('/[0-9]/')
        ->and(mb_strlen((string) $capturedData['password']))->toBe(32)
        ->and($capturedData['database_ids'])->toBe([1])
        ->and($recorder->environment)->toContain('DB_PASSWORD=' . $capturedData['password']);
});

test('lists every review environment of the server', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('list')
        ->once()
        ->with(12345)
        ->andReturn([
            makeSiteData(100, 'feat-login.review.example.com'),
            makeSiteData(300, 'production.other-domain.com'),
            makeSiteData(200, 'fix-bug.review.example.com'),
        ]);

    $environments = makeEnvironmentBuilder($mocks['forge'])->listAll();

    expect($environments)->toHaveCount(2)
        ->and($environments[0])->toBeInstanceOf(EnvironmentData::class)
        ->siteId->toBe(100)
        ->domain->toBe('feat-login.review.example.com')
        ->and($environments[1])->toBeInstanceOf(EnvironmentData::class)
        ->siteId->toBe(200)
        ->domain->toBe('fix-bug.review.example.com');
});

test('returns an empty array when there are no review environments', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('list')
        ->once()
        ->with(12345)
        ->andReturn([makeSiteData(100, 'production.other-domain.com')]);

    expect(makeEnvironmentBuilder($mocks['forge'])->listAll())->toBeEmpty();
});

test('uses the repository branch of the site as the branch of the environment', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('list')
        ->once()
        ->andReturn([makeSiteData(100, 'feat-login.review.example.com')]);

    $environments = makeEnvironmentBuilder($mocks['forge'])->listAll();

    expect($environments[0]->branch)->toBe('main');
});

test('uses the slug as the branch when the site has no repository branch', function (): void {
    $mocks = makeForgeMocks();

    $mocks['sites']->shouldReceive('list')
        ->once()
        ->andReturn([makeSiteData(100, 'feat-login.review.example.com', repositoryBranch: null)]);

    $environments = makeEnvironmentBuilder($mocks['forge'])->listAll();

    expect($environments[0]->branch)->toBe('feat-login');
});

test('obtains a certificate for the site domain when SSL is enabled', function (array $configured, array $expected): void {
    config([
        'forge-test-branches.ssl.enabled' => true,
        'forge-test-branches.ssl.verification_method' => $configured[0],
        'forge-test-branches.ssl.key_type' => $configured[1],
    ]);

    $mocks = makeForgeMocks();
    expectEnvironmentCreation($mocks, 'review_feat_ssl', 'feat-ssl.review.example.com');

    $domainRecord = new DomainData(id: 10, serverId: 12345, siteId: 100, name: 'feat-ssl.review.example.com', type: 'primary', status: 'enabled');

    $mocks['domains']->shouldReceive('findByName')
        ->once()
        ->with(12345, 100, 'feat-ssl.review.example.com')
        ->andReturn($domainRecord);
    $mocks['domains']->shouldReceive('waitForEnabled')
        ->once()
        ->with(12345, 100, 10)
        ->andReturn($domainRecord);
    $mocks['domains']->shouldReceive('obtainLetsEncryptCertificate')
        ->once()
        ->with(12345, 100, 10, ...$expected)
        ->andReturn(new CertificateData(id: 5, serverId: 12345, siteId: 100, domainId: 10, type: 'letsencrypt', requestStatus: 'creating', status: 'installing', active: false));
    $mocks['domains']->shouldReceive('waitForCertificateActivation')
        ->once()
        ->with(12345, 100, 10, 5)
        ->andReturn(new CertificateData(id: 5, serverId: 12345, siteId: 100, domainId: 10, type: 'letsencrypt', requestStatus: 'created', status: 'installed', active: true));

    $environment = makeEnvironmentBuilder($mocks['forge'])->create('feat/ssl');

    expect($environment)->toBeInstanceOf(EnvironmentData::class)
        ->domain->toBe('feat-ssl.review.example.com');
})->with([
    'configured' => [['dns-01', 'rsa'], ['dns-01', 'rsa']],
    'null, using the defaults' => [[null, null], ['http-01', 'ecdsa']],
]);

test('rolls back when the domain of the certificate is not found', function (): void {
    config(['forge-test-branches.ssl.enabled' => true]);

    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()->andReturn(makeDatabaseData(1, 'review_feat_ssl'));
    $mocks['databases']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseData(1, 'review_feat_ssl'));
    $mocks['databaseUsers']->shouldReceive('create')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_ssl'));
    $mocks['databaseUsers']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_ssl'));
    $mocks['sites']->shouldReceive('create')->once()->andReturn(makeSiteData(100, 'feat-ssl.review.example.com'));
    $mocks['sites']->shouldReceive('waitForInstallation')->once()->andReturn(makeSiteData(100, 'feat-ssl.review.example.com'));
    $mocks['sites']->shouldReceive('getEnvironmentFile')->once()->andReturn('APP_NAME=Laravel');
    $mocks['sites']->shouldReceive('updateEnvironmentFile')->once();
    $mocks['sites']->shouldReceive('waitForEnvironmentFileContaining')->once();
    $mocks['sites']->shouldReceive('updateDeploymentScript')->once();
    $mocks['domains']->shouldReceive('findByName')->once()->andReturnNull();
    $mocks['domains']->shouldNotReceive('waitForEnabled');
    $mocks['domains']->shouldNotReceive('obtainLetsEncryptCertificate');
    $mocks['sites']->shouldNotReceive('deploy');

    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 100);
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2);
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/ssl'))
        ->toThrow(RuntimeException::class, 'Domain not found on site: feat-ssl.review.example.com');
});

test('does not enable quick deploy when it is disabled', function (): void {
    config(['forge-test-branches.deploy.quick_deploy' => false]);

    $mocks = makeForgeMocks();
    $recorder = expectEnvironmentCreation($mocks, 'review_feat_no_qd', 'feat-no-qd.review.example.com');

    $environment = makeEnvironmentBuilder($mocks['forge'])->create('feat/no-qd');

    expect($environment)->toBeInstanceOf(EnvironmentData::class)
        ->domain->toBe('feat-no-qd.review.example.com')
        ->and($recorder->calls)->not->toContain('sites.enableQuickDeploy');
});

test('creates nothing when the configuration is invalid', function (): void {
    config(['forge-test-branches.server_id' => null]);

    $mocks = makeForgeMocks();
    $mocks['databases']->shouldNotReceive('create');
    $mocks['databaseUsers']->shouldNotReceive('create');
    $mocks['sites']->shouldNotReceive('create');

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/invalid'))
        ->toThrow(ConfigurationException::class, 'Forge server ID not configured');
});

test('destroys the environment', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 100);
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2);
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    makeEnvironmentBuilder($mocks['forge'])->destroy(makeEnvironmentData());
});

test('writes the credentials and the configured variables to the environment file', function (): void {
    config(['forge-test-branches.env_variables' => ['APP_URL' => 'https://{slug}.review.example.com']]);

    $mocks = makeForgeMocks();
    $recorder = expectEnvironmentCreation($mocks, 'review_feat_login', 'feat-login.review.example.com');

    makeEnvironmentBuilder($mocks['forge'])->create('feat/login');

    expect($recorder->environment)
        ->toContain('DB_DATABASE=review_feat_login')
        ->toContain('DB_USERNAME=review_feat_login')
        ->toContain("DB_PASSWORD={$recorder->databaseUser->password}")
        ->toContain('APP_URL=https://feat-login.review.example.com')
        ->and($recorder->database->name)->toBe('review_feat_login');
});

test('rolls back the database when its installation times out', function (): void {
    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()->andReturn(makeDatabaseData(1, 'review_feat_fail', 'installing'));
    $mocks['databases']->shouldReceive('waitForInstallation')->once()
        ->andThrow(new RuntimeException('Timeout waiting for database installation'));

    $mocks['databaseUsers']->shouldNotReceive('create');
    $mocks['sites']->shouldNotReceive('create');
    $mocks['sites']->shouldNotReceive('delete');
    $mocks['databaseUsers']->shouldNotReceive('delete');
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/fail'))
        ->toThrow(RuntimeException::class, 'Timeout waiting for database installation');
});

test('rolls back only the database when the user cannot be created', function (): void {
    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()->andReturn(makeDatabaseData(1, 'review_feat_userfail'));
    $mocks['databases']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseData(1, 'review_feat_userfail'));
    $mocks['databaseUsers']->shouldReceive('create')->once()->andThrow(new RuntimeException('User creation failed'));

    $mocks['sites']->shouldNotReceive('create');
    $mocks['sites']->shouldNotReceive('delete');
    $mocks['databaseUsers']->shouldNotReceive('delete');
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/userfail'))
        ->toThrow(RuntimeException::class, 'User creation failed');
});

test('rolls back the user and the database when the user installation times out', function (): void {
    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()->andReturn(makeDatabaseData(1, 'review_feat_userwait'));
    $mocks['databases']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseData(1, 'review_feat_userwait'));
    $mocks['databaseUsers']->shouldReceive('create')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_userwait', 'installing'));
    $mocks['databaseUsers']->shouldReceive('waitForInstallation')->once()
        ->andThrow(new RuntimeException('Timeout waiting for database user installation'));

    $mocks['sites']->shouldNotReceive('create');
    $mocks['sites']->shouldNotReceive('delete');
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2);
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/userwait'))
        ->toThrow(RuntimeException::class, 'Timeout waiting for database user installation');
});

test('rolls back the user and the database when the site cannot be created', function (): void {
    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()->andReturn(makeDatabaseData(1, 'review_feat_sitefail'));
    $mocks['databases']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseData(1, 'review_feat_sitefail'));
    $mocks['databaseUsers']->shouldReceive('create')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_sitefail'));
    $mocks['databaseUsers']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_sitefail'));
    $mocks['sites']->shouldReceive('create')->once()->andThrow(new RuntimeException('Unprocessable Entity (422)'));

    $mocks['sites']->shouldNotReceive('delete');
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2);
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/sitefail'))
        ->toThrow(RuntimeException::class, 'Unprocessable Entity (422)');
});

test('rolls back everything when the .env update is never confirmed', function (): void {
    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()->andReturn(makeDatabaseData(1, 'review_feat_envfail'));
    $mocks['databases']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseData(1, 'review_feat_envfail'));
    $mocks['databaseUsers']->shouldReceive('create')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_envfail'));
    $mocks['databaseUsers']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_envfail'));
    $mocks['sites']->shouldReceive('create')->once()->andReturn(makeSiteData(100, 'feat-envfail.review.example.com'));
    $mocks['sites']->shouldReceive('waitForInstallation')->once()->andReturn(makeSiteData(100, 'feat-envfail.review.example.com'));
    $mocks['sites']->shouldReceive('getEnvironmentFile')->once()->andReturn('APP_NAME=Laravel');
    $mocks['sites']->shouldReceive('updateEnvironmentFile')->once();
    $mocks['sites']->shouldReceive('waitForEnvironmentFileContaining')->once()
        ->andThrow(new RuntimeException('Timeout waiting for environment file update'));

    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 100);
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2);
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/envfail'))
        ->toThrow(RuntimeException::class, 'Timeout waiting for environment file update');
});

test('rolls back everything when the deploy fails', function (): void {
    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()->andReturn(makeDatabaseData(1, 'review_feat_deployfail'));
    $mocks['databases']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseData(1, 'review_feat_deployfail'));
    $mocks['databaseUsers']->shouldReceive('create')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_deployfail'));
    $mocks['databaseUsers']->shouldReceive('waitForInstallation')->once()->andReturn(makeDatabaseUserData(2, 'review_feat_deployfail'));
    $mocks['sites']->shouldReceive('create')->once()->andReturn(makeSiteData(100, 'feat-deployfail.review.example.com'));
    $mocks['sites']->shouldReceive('waitForInstallation')->once()->andReturn(makeSiteData(100, 'feat-deployfail.review.example.com'));
    $mocks['sites']->shouldReceive('getEnvironmentFile')->once()->andReturn('APP_NAME=Laravel');
    $mocks['sites']->shouldReceive('updateEnvironmentFile')->once();
    $mocks['sites']->shouldReceive('waitForEnvironmentFileContaining')->once();
    $mocks['sites']->shouldReceive('updateDeploymentScript')->once();
    $mocks['sites']->shouldReceive('enableQuickDeploy')->once();
    $mocks['sites']->shouldReceive('deploy')->once()->andThrow(new RuntimeException('Deploy trigger failed'));

    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 100);
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2);
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/deployfail'))
        ->toThrow(RuntimeException::class, 'Deploy trigger failed');
});

test('rolls back nothing when no resource was created', function (): void {
    $mocks = makeForgeMocks();

    $mocks['databases']->shouldReceive('create')->once()
        ->andThrow(new RuntimeException('Database creation failed'));

    $mocks['sites']->shouldNotReceive('delete');
    $mocks['databaseUsers']->shouldNotReceive('delete');
    $mocks['databases']->shouldNotReceive('delete');

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/fail-early'))
        ->toThrow(RuntimeException::class, 'Database creation failed');
});

test('sends the deploy script of the environment branch', function (): void {
    $mocks = makeForgeMocks();
    $recorder = expectEnvironmentCreation($mocks, 'review_feat_script', 'feat-script.review.example.com');

    makeEnvironmentBuilder($mocks['forge'])->create('feat/script');

    expect($recorder->script)
        ->toContain('git fetch origin feat/script')
        ->toContain('git reset --hard origin/feat/script');
});

test('accepts the server id as a string, the way it comes from the .env file', function (): void {
    config(['forge-test-branches.server_id' => '12345']);

    $mocks = makeForgeMocks();
    expectEnvironmentCreation($mocks, 'review_feat_login', 'feat-login.review.example.com');
    $mocks['sites']->shouldReceive('list')->once()->with(12345)->andReturn([]);
    $mocks['sites']->shouldReceive('findByName')->once()->with(12345, 'feat-login.review.example.com')->andReturnNull();

    $builder = makeEnvironmentBuilder($mocks['forge']);

    expect($builder->create('feat/login')->serverId)->toBe(12345)
        ->and($builder->listAll())->toBe([])
        ->and($builder->find('feat/login'))->toBeNull();
});

test('accepts the lowest server id', function (): void {
    config(['forge-test-branches.server_id' => 1]);

    $mocks = makeForgeMocks();
    $mocks['databases']->shouldReceive('create')->once()->with(1, Mockery::any())->andThrow(new RuntimeException('Forge is down'));

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'])->create('feat/login'))
        ->toThrow(RuntimeException::class, 'Forge is down');
});

test('creates the site with loosely typed optional settings', function (): void {
    config([
        'forge-test-branches.site.directory' => null,
        'forge-test-branches.site.php_version' => null,
        'forge-test-branches.site.isolated' => null,
        'forge-test-branches.site.zero_downtime_deployments' => null,
    ]);

    $mocks = makeForgeMocks();
    $recorder = expectEnvironmentCreation($mocks, 'review_feat_login', 'feat-login.review.example.com');

    makeEnvironmentBuilder($mocks['forge'])->create('feat/login');

    expect($recorder->site)
        ->webDirectory->toBe('')
        ->phpVersion->toBe('')
        ->isIsolated->toBeFalse()
        ->zeroDowntimeDeployments->toBeFalse();
});

test('logs each step of the creation', function (): void {
    config(['forge-test-branches.ssl.enabled' => true]);

    $mocks = makeForgeMocks();
    expectEnvironmentCreation($mocks, 'review_feat_login', 'feat-login.review.example.com');

    $domain = new DomainData(id: 10, serverId: 12345, siteId: 100, name: 'feat-login.review.example.com', type: 'primary', status: 'enabled');
    $certificate = new CertificateData(id: 5, serverId: 12345, siteId: 100, domainId: 10, type: 'letsencrypt', requestStatus: 'created', status: 'installed', active: true);
    $mocks['domains']->shouldReceive('findByName', 'waitForEnabled')->andReturn($domain);
    $mocks['domains']->shouldReceive('obtainLetsEncryptCertificate', 'waitForCertificateActivation')->andReturn($certificate);

    $logger = new RecordingLogger();
    makeEnvironmentBuilder($mocks['forge'], $logger)->create('feat/login');

    expect($logger->records)->toBe([
        ['info', 'Creating environment', ['branch' => 'feat/login', 'domain' => 'feat-login.review.example.com', 'server_id' => 12345]],
        ['debug', 'Database created', ['database' => 'review_feat_login']],
        ['debug', 'Database user created', ['user' => 'review_feat_login']],
        ['debug', 'Site created', ['site_id' => 100, 'domain' => 'feat-login.review.example.com']],
        ['debug', 'Site installed with git repository', ['branch' => 'feat/login']],
        ['debug', 'SSL certificate obtained', ['domain' => 'feat-login.review.example.com']],
        ['info', 'Environment created', ['branch' => 'feat/login', 'domain' => 'feat-login.review.example.com', 'site_id' => 100]],
    ]);
});

test('rolls back the site, the user and the database when the site installation fails', function (): void {
    $mocks = makeForgeMocks();
    expectFailedSiteInstallation($mocks);

    $mocks['sites']->shouldReceive('delete')->once()->with(12345, 100);
    $mocks['databaseUsers']->shouldReceive('delete')->once()->with(12345, 2);
    $mocks['databases']->shouldReceive('delete')->once()->with(12345, 1);

    $logger = new RecordingLogger();

    expect(fn (): EnvironmentData => makeEnvironmentBuilder($mocks['forge'], $logger)->create('feat/login'))
        ->toThrow(RuntimeException::class, 'Site installation failed')
        ->and(array_slice($logger->records, -4))->toBe([
            ['error', 'Environment creation failed, rolling back', ['branch' => 'feat/login', 'error' => 'Site installation failed']],
            ['debug', 'Rollback: site deleted', ['site_id' => 100]],
            ['debug', 'Rollback: database user deleted', ['user_id' => 2]],
            ['debug', 'Rollback: database deleted', ['database_id' => 1]],
        ]);
});

test('logs how many environments were listed', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('list')->once()->andReturn([makeSiteData(100, 'feat-login.review.example.com')]);

    $logger = new RecordingLogger();
    makeEnvironmentBuilder($mocks['forge'], $logger)->listAll();

    expect($logger->records)->toBe([['debug', 'Listed environments', ['count' => 1]]]);
});

test('logs the deploy before and after triggering it', function (): void {
    $mocks = makeForgeMocks();
    $mocks['sites']->shouldReceive('deploy')->once();

    $logger = new RecordingLogger();
    makeEnvironmentBuilder($mocks['forge'], $logger)->deploy(makeEnvironmentData());

    expect($logger->records)->toBe([
        ['info', 'Deploy started', ['branch' => 'feat/login', 'domain' => 'feat-login.review.example.com', 'site_id' => 100]],
        ['info', 'Deploy triggered', ['branch' => 'feat/login', 'domain' => 'feat-login.review.example.com']],
    ]);
});

test('is shared by the container', function (): void {
    config(['forge-test-branches.forge_api_token' => 'test-token', 'forge-test-branches.organization' => 'test-org']);

    expect(resolve(EnvironmentBuilder::class))->toBe(resolve(EnvironmentBuilder::class));
});
