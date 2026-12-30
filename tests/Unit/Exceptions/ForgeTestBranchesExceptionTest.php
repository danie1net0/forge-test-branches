<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Exceptions\ForgeTestBranchesException;

test('can be caught as a RuntimeException', function (): void {
    $exception = new class('Something went wrong') extends ForgeTestBranchesException {
    };

    expect($exception)
        ->toBeInstanceOf(RuntimeException::class)
        ->getMessage()->toBe('Something went wrong');
});
