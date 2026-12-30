<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Exceptions\{ForgeTestBranchesException, ResourceTimeoutException};

test('tells the resource, the attempts and the last known state', function (): void {
    expect(ResourceTimeoutException::afterAttempts('site installation', 30, 'status=installing'))
        ->toBeInstanceOf(ForgeTestBranchesException::class)
        ->getMessage()->toBe('Timeout waiting for site installation after 30 attempts (last known state: status=installing).');
});
