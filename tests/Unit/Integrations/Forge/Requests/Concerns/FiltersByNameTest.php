<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Concerns\FiltersByName;
use Saloon\Enums\Method;
use Saloon\Http\Request;

test('adds the name filter to the query and returns the same request', function (): void {
    $request = new class() extends Request {
        use FiltersByName;

        protected Method $method = Method::GET;

        public function resolveEndpoint(): string
        {
            return '/resources';
        }
    };

    expect($request->filterByName('review_feat_login'))->toBe($request)
        ->and($request->query()->all())->toBe(['filter[name]' => 'review_feat_login']);
});
