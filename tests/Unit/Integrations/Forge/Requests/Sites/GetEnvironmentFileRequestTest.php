<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\ForgeConnector;
use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Sites\GetEnvironmentFileRequest;
use Saloon\Http\Faking\{MockClient, MockResponse};

test('resolves the endpoint', function (): void {
    expect(new GetEnvironmentFileRequest(123, 456)->resolveEndpoint())->toBe('/servers/123/sites/456/environment');
});

test('uses the GET method', function (): void {
    expect(new GetEnvironmentFileRequest(123, 456)->getMethod()->value)->toBe('GET');
});

test('returns the content of the environment file', function (): void {
    $connector = new ForgeConnector('test-token', 'test-org');
    $connector->withMockClient(new MockClient([
        GetEnvironmentFileRequest::class => MockResponse::make(forgeDocument(forgeResource('environments', 456, ['content' => 'APP_ENV=production']))),
    ]));

    $request = new GetEnvironmentFileRequest(123, 456);

    expect($request->createDtoFromResponse($connector->send($request)))->toBe('APP_ENV=production');
});
