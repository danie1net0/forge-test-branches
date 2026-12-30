<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Sites\UpdateEnvironmentFileRequest;

test('resolves the endpoint', function (): void {
    expect(new UpdateEnvironmentFileRequest(123, 456, 'APP_ENV=production')->resolveEndpoint())->toBe('/servers/123/sites/456/environment');
});

test('uses the PUT method', function (): void {
    expect(new UpdateEnvironmentFileRequest(123, 456, 'APP_ENV=production')->getMethod()->value)->toBe('PUT');
});

test('sends the new content in the body', function (): void {
    expect(new UpdateEnvironmentFileRequest(123, 456, 'APP_ENV=production')->body()->all())->toBe(['environment' => 'APP_ENV=production']);
});
