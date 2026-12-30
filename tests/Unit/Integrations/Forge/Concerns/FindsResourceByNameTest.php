<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\Contracts\HasNameAttribute;
use Ddr\ForgeTestBranches\Integrations\Forge\Concerns\FindsResourceByName;

function namedResource(string $name): HasNameAttribute
{
    return new readonly class($name) implements HasNameAttribute {
        public function __construct(private string $name)
        {
        }

        public function getName(): string
        {
            return $this->name;
        }
    };
}

beforeEach(function (): void {
    $this->finder = new class() {
        use FindsResourceByName;

        /** @param array<int, HasNameAttribute> $resources */
        public function find(array $resources, string $name): ?HasNameAttribute
        {
            return $this->firstMatchingName($resources, $name);
        }
    };
});

test('returns the first resource with exactly the same name', function (): void {
    $expected = namedResource('review');
    $resources = [namedResource('review_other'), $expected, namedResource('review')];

    expect($this->finder->find($resources, 'review'))->toBe($expected);
});

test('returns null when no resource has the name', function (): void {
    expect($this->finder->find([namedResource('review_other')], 'review'))->toBeNull();
});
