<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Sites\UpdateDeploymentScriptRequest;

test('resolves the endpoint', function (): void {
    expect(new UpdateDeploymentScriptRequest(123, 456, 'git pull origin main')->resolveEndpoint())->toBe('/servers/123/sites/456/deployments/script');
});

test('uses the PUT method', function (): void {
    expect(new UpdateDeploymentScriptRequest(123, 456, 'git pull origin main')->getMethod()->value)->toBe('PUT');
});

test('sends the new content in the body', function (): void {
    expect(new UpdateDeploymentScriptRequest(123, 456, 'git pull origin main')->body()->all())->toBe(['content' => 'git pull origin main']);
});
