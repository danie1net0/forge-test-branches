<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\DomainBuilder;

test('builds the domain with the configured pattern', function (): void {
    config([
        'forge-test-branches.domain.pattern' => '{branch}.{base}',
        'forge-test-branches.domain.base' => 'review.example.com',
    ]);

    $builder = new DomainBuilder();

    expect($builder->build('feat-hu-123'))->toBe('feat-hu-123.review.example.com');
});

test('supports a custom pattern', function (): void {
    config([
        'forge-test-branches.domain.pattern' => 'review-{branch}.{base}',
        'forge-test-branches.domain.base' => 'example.com',
    ]);

    $builder = new DomainBuilder();

    expect($builder->build('feat-hu-123'))->toBe('review-feat-hu-123.example.com');
});

test('extracts the slug of a domain with the default pattern', function (): void {
    config([
        'forge-test-branches.domain.pattern' => '{branch}.{base}',
        'forge-test-branches.domain.base' => 'review.example.com',
    ]);

    $builder = new DomainBuilder();

    expect($builder->extractSlugFromDomain('feat-hu-123.review.example.com'))->toBe('feat-hu-123');
});

test('extracts the slug of a domain with a custom pattern', function (): void {
    config([
        'forge-test-branches.domain.pattern' => 'review-{branch}.{base}',
        'forge-test-branches.domain.base' => 'example.com',
    ]);

    $builder = new DomainBuilder();

    expect($builder->extractSlugFromDomain('review-feat-hu-123.example.com'))->toBe('feat-hu-123');
});

test('returns null for a domain that does not match the pattern', function (): void {
    config([
        'forge-test-branches.domain.pattern' => '{branch}.{base}',
        'forge-test-branches.domain.base' => 'review.example.com',
    ]);

    $builder = new DomainBuilder();

    expect($builder->extractSlugFromDomain('other.domain.com'))->toBeNull()
        ->and($builder->extractSlugFromDomain('review.example.com'))->toBeNull();
});

test('extracts from a built domain the slug that it was built with', function (): void {
    config([
        'forge-test-branches.domain.pattern' => '{branch}.{base}',
        'forge-test-branches.domain.base' => 'review.example.com',
    ]);

    $builder = new DomainBuilder();
    $slug = 'feat-login';

    expect($builder->extractSlugFromDomain($builder->build($slug)))->toBe($slug);
});

test('finds no slug when the base domain is not configured', function (): void {
    config(['forge-test-branches.domain.base' => null]);

    expect(new DomainBuilder()->extractSlugFromDomain('feat-login.review.example.com'))->toBeNull();
});

test('finds no slug when the pattern has no place for the branch', function (?string $pattern): void {
    config([
        'forge-test-branches.domain.pattern' => $pattern,
        'forge-test-branches.domain.base' => 'example.com',
    ]);

    expect(new DomainBuilder()->extractSlugFromDomain('example.com'))->toBeNull();
})->with([
    'only the base domain' => ['{base}'],
    'no pattern' => [null],
]);

test('is shared by the container', function (): void {
    expect(resolve(DomainBuilder::class))->toBe(resolve(DomainBuilder::class));
});
