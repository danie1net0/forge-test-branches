<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Exceptions\{DomainNotFoundException, ForgeTestBranchesException};

test('names the domain that is not on the site', function (): void {
    expect(DomainNotFoundException::onSite('feat-login.review.example.com'))
        ->toBeInstanceOf(ForgeTestBranchesException::class)
        ->getMessage()->toBe('Domain not found on site: feat-login.review.example.com');
});
