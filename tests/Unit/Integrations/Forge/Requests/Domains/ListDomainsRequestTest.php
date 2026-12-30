<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\DomainData;
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeConnector;
use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Domains\ListDomainsRequest;
use Saloon\Http\Faking\{MockClient, MockResponse};

test('resolves the endpoint', function (): void {
    $request = new ListDomainsRequest(123, 456);

    expect($request->resolveEndpoint())->toBe('/servers/123/sites/456/domains');
});

test('uses the GET method', function (): void {
    $request = new ListDomainsRequest(123, 456);

    expect($request->getMethod()->value)->toBe('GET');
});

test('has no name filter, which the API does not accept for domains', function (): void {
    $request = new ListDomainsRequest(123, 456);

    expect(method_exists($request, 'filterByName'))->toBeFalse();
});

test('lists the domains as DTOs', function (): void {
    $mockClient = new MockClient([
        ListDomainsRequest::class => MockResponse::make(forgeCollection([
            forgeResource('domains', 10, forgeDomainAttributes('feat-login.review.example.com')),
        ])),
    ]);

    $connector = new ForgeConnector('test-token', 'test-org');
    $connector->withMockClient($mockClient);

    $request = new ListDomainsRequest(123, 456);
    $response = $connector->send($request);
    $result = $request->createDtoFromResponse($response);

    expect($result)->toHaveCount(1)
        ->and($result[0])->toBeInstanceOf(DomainData::class)
        ->id->toBe(10)
        ->serverId->toBe(123)
        ->siteId->toBe(456)
        ->name->toBe('feat-login.review.example.com');
});
