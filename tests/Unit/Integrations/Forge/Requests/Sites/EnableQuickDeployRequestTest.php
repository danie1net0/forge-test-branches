<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Sites\EnableQuickDeployRequest;

test('resolves the endpoint', function (): void {
    expect(new EnableQuickDeployRequest(123, 456)->resolveEndpoint())->toBe('/servers/123/sites/456/deployments/push-to-deploy');
});

test('uses the POST method', function (): void {
    expect(new EnableQuickDeployRequest(123, 456)->getMethod()->value)->toBe('POST');
});
