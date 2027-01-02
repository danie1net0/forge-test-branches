<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\EnvironmentData;
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeClient;
use Ddr\ForgeTestBranches\Integrations\Forge\Resources\{DatabaseResource, DatabaseUserResource, DomainResource, SiteResource};
use Ddr\ForgeTestBranches\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Mockery\MockInterface;

uses(TestCase::class)->in(__DIR__);

/**
 * @param array<string, mixed> $attributes
 * @return array<string, mixed>
 */
function forgeResource(string $type, int $id, array $attributes): array
{
    $resource = [];
    $resource['id'] = (string) $id;
    $resource['type'] = $type;
    $resource['attributes'] = $attributes;
    $resource['links'] = ['self' => ['href' => "https://forge.laravel.com/api/{$type}/{$id}"]];

    return $resource;
}

/**
 * A single-resource JSON:API document (a GET/POST for one record). Unlike a
 * collection response, it carries no pagination `links`/`meta`.
 *
 * @param array<string, mixed> $data
 * @return array<string, mixed>
 */
function forgeDocument(array $data): array
{
    $document = [];
    $document['data'] = $data;

    return $document;
}

/**
 * A collection JSON:API document (a paginated list response).
 *
 * @param array<int, array<string, mixed>> $data
 * @return array<string, mixed>
 */
function forgeCollection(array $data, ?string $nextCursor = null): array
{
    $collection = [];
    $collection['data'] = $data;
    $collection['links'] = ['first' => null, 'last' => null, 'prev' => null, 'next' => null];
    $collection['meta'] = ['per_page' => 30, 'next_cursor' => $nextCursor, 'prev_cursor' => null];

    return $collection;
}

/**
 * @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function forgeSiteAttributes(string $name = 'test.example.com', array $overrides = []): array
{
    $attributes = [];
    $attributes['name'] = $name;
    $attributes['status'] = 'installed';
    $attributes['url'] = "https://{$name}";
    $attributes['user'] = 'forge';
    $attributes['https'] = false;
    $attributes['web_directory'] = '/public';
    $attributes['root_directory'] = "/home/forge/{$name}";
    $attributes['aliases'] = [];
    $attributes['php_version'] = 'php84';
    $attributes['deployment_status'] = null;
    $attributes['quick_deploy'] = true;
    $attributes['isolated'] = false;
    $attributes['repository'] = [
        'provider' => 'gitlab',
        'url' => 'user/repo',
        'branch' => 'main',
        'status' => 'installed',
    ];
    $attributes['app_type'] = 'Laravel';
    $attributes['created_at'] = '2025-07-29T09:00:00Z';
    $attributes['updated_at'] = '2025-07-29T09:00:00Z';

    return array_merge($attributes, $overrides);
}

/**
 * @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function forgeDatabaseAttributes(string $name = 'review_feat_login', array $overrides = []): array
{
    $attributes = [];
    $attributes['name'] = $name;
    $attributes['status'] = 'installed';
    $attributes['created_at'] = '2025-07-29T09:00:00Z';
    $attributes['updated_at'] = '2025-07-30T09:00:00Z';

    return array_merge($attributes, $overrides);
}

/**
 * @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function forgeDatabaseUserAttributes(string $name = 'review_feat_login', array $overrides = []): array
{
    $attributes = [];
    $attributes['name'] = $name;
    $attributes['status'] = 'installed';
    $attributes['created_at'] = '2025-07-29T09:00:00Z';
    $attributes['updated_at'] = '2025-07-30T09:00:00Z';

    return array_merge($attributes, $overrides);
}

/**
 * @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function forgeDomainAttributes(string $name = 'feat-login.review.example.com', array $overrides = []): array
{
    $attributes = [];
    $attributes['name'] = $name;
    $attributes['type'] = 'primary';
    $attributes['status'] = 'enabled';
    $attributes['www_redirect_type'] = null;
    $attributes['allow_wildcard_subdomains'] = false;
    $attributes['created_at'] = '2025-07-29T09:00:00Z';
    $attributes['updated_at'] = '2025-07-30T09:00:00Z';

    return array_merge($attributes, $overrides);
}

/**
 * @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function forgeCertificateAttributes(array $overrides = []): array
{
    $attributes = [];
    $attributes['type'] = 'letsencrypt';
    $attributes['verification_method'] = 'http-01';
    $attributes['key_type'] = 'ecdsa';
    $attributes['preferred_chain'] = null;
    $attributes['request_status'] = 'created';
    $attributes['status'] = 'installed';
    $attributes['active'] = true;
    $attributes['created_at'] = '2025-07-29T09:00:00Z';
    $attributes['updated_at'] = '2025-07-30T09:00:00Z';

    return array_merge($attributes, $overrides);
}

function makeEnvironmentData(string $branch = 'feat/login', int $siteId = 100): EnvironmentData
{
    $slug = str_replace('/', '-', $branch);

    return new EnvironmentData(
        branch: $branch,
        slug: $slug,
        domain: "{$slug}.review.example.com",
        serverId: 12345,
        siteId: $siteId,
        databaseId: 1,
        databaseUserId: 2,
    );
}

/**
 * @return array{forge: ForgeClient&MockInterface, sites: SiteResource&MockInterface, domains: DomainResource&MockInterface, databases: DatabaseResource&MockInterface, databaseUsers: DatabaseUserResource&MockInterface}
 */
function makeForgeMocks(): array
{
    $resources = [
        'sites' => Mockery::mock(SiteResource::class),
        'domains' => Mockery::mock(DomainResource::class),
        'databases' => Mockery::mock(DatabaseResource::class),
        'databaseUsers' => Mockery::mock(DatabaseUserResource::class),
    ];

    $forge = Mockery::mock(ForgeClient::class);

    foreach ($resources as $method => $resource) {
        $forge->shouldReceive($method)->andReturn($resource);
    }

    $resources['forge'] = $forge;

    return $resources;
}

/** The output of the last `Artisan::call()`, with the same line endings on every platform. */
function commandOutput(): string
{
    return str_replace(PHP_EOL, "\n", Artisan::output());
}
