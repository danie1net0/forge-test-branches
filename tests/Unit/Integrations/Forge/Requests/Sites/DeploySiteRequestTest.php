<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Sites\DeploySiteRequest;

test('resolves the endpoint', function (): void {
    expect(new DeploySiteRequest(123, 456)->resolveEndpoint())->toBe('/servers/123/sites/456/deployments');
});

test('uses the POST method', function (): void {
    expect(new DeploySiteRequest(123, 456)->getMethod()->value)->toBe('POST');
});
