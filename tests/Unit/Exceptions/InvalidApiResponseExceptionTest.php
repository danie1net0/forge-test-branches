<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Exceptions\{ForgeTestBranchesException, InvalidApiResponseException};

test('names the field missing from the response', function (string $constructor, string $message): void {
    expect(InvalidApiResponseException::$constructor())
        ->toBeInstanceOf(ForgeTestBranchesException::class)
        ->getMessage()->toBe($message);
})->with([
    'data' => [
        'missingDataField',
        'The Forge API response is missing the expected "data" field.',
    ],
    'id' => [
        'missingIdField',
        'The Forge API response is missing the expected "id" field.',
    ],
]);
