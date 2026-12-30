<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\ForgeConnector;
use Ddr\ForgeTestBranches\Integrations\Forge\Requests\PaginatedRequest;
use Saloon\Http\Faking\{MockClient, MockResponse};

beforeEach(function (): void {
    $this->request = new class() extends PaginatedRequest {
        public function resolveEndpoint(): string
        {
            return '/servers/123/items';
        }

        /** @param array<string, mixed> $attributes */
        protected function createItem(array $attributes): string
        {
            return "{$attributes['server_id']}:{$attributes['id']}:{$attributes['name']}";
        }

        /** @return array<string, int> */
        protected function parentAttributes(): array
        {
            $attributes = [];
            $attributes['server_id'] = 123;

            return $attributes;
        }
    };
});

test('uses the GET method', function (): void {
    expect($this->request->getMethod()->value)->toBe('GET');
});

test('creates one item per resource, with the attributes of the parent', function (): void {
    $connector = new ForgeConnector('test-token', 'test-org');
    $connector->withMockClient(new MockClient([
        MockResponse::make(forgeCollection([
            forgeResource('items', 1, ['name' => 'first']),
            forgeResource('items', 2, ['name' => 'second']),
        ])),
    ]));

    expect($this->request->createDtoFromResponse($connector->send($this->request)))->toBe([
        '123:1:first',
        '123:2:second',
    ]);
});

test('adds the cursor to the query and returns the same request', function (): void {
    expect($this->request->withCursor('next-page'))->toBe($this->request)
        ->and($this->request->query()->all())->toBe(['page[cursor]' => 'next-page']);
});

test('removes the cursor when it is null and returns the same request', function (): void {
    $this->request->withCursor('next-page');

    expect($this->request->withCursor(null))->toBe($this->request)
        ->and($this->request->query()->all())->toBe([]);
});
