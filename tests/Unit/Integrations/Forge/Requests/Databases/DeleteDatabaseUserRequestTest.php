<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Databases\DeleteDatabaseUserRequest;

test('resolves the endpoint', function (): void {
    expect(new DeleteDatabaseUserRequest(123, 7)->resolveEndpoint())->toBe('/servers/123/database/users/7');
});

test('uses the DELETE method', function (): void {
    expect(new DeleteDatabaseUserRequest(123, 7)->getMethod()->value)->toBe('DELETE');
});
