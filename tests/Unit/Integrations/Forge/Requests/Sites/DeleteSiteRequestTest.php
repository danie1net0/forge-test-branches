<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Sites\DeleteSiteRequest;

test('resolves the endpoint', function (): void {
    expect(new DeleteSiteRequest(123, 456)->resolveEndpoint())->toBe('/servers/123/sites/456');
});

test('uses the DELETE method', function (): void {
    expect(new DeleteSiteRequest(123, 456)->getMethod()->value)->toBe('DELETE');
});
