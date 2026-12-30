<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Exceptions\{ForgeTestBranchesException, ResourceFailedException};

test('tells which resource failed and why', function (): void {
    expect(ResourceFailedException::withReason('site installation', 'status=failed'))
        ->toBeInstanceOf(ForgeTestBranchesException::class)
        ->getMessage()->toBe('site installation failed: status=failed');
});
