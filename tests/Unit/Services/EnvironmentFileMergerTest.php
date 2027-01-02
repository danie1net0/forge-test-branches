<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\EnvironmentFileMerger;
use Dotenv\Dotenv;

test('merges the new variables into the current environment file', function (): void {
    $current = implode("\n", [
        'APP_ENV=local',
        '',
        '  # OLD_KEY=old',
        'APP_KEY=base64:abc==',
        'NOT_A_VARIABLE',
        'COLOR=red#',
    ]);

    expect(new EnvironmentFileMerger()->merge($current, ['APP_ENV' => 'staging', 'APP_PORT' => '8080']))->toBe(implode("\n", [
        'APP_ENV=staging',
        'APP_KEY=base64:abc==',
        'COLOR=red#',
        'APP_PORT=8080',
    ]));
});

test('writes each value in a format that phpdotenv reads back, without interpolating $', function (string $value, string $line): void {
    $file = new EnvironmentFileMerger()->merge('', ['VARIABLE' => $value]);

    // Dotenv::parse() runs the full pipeline, including `$` interpolation,
    // unlike the raw Parser: it is the only way to prove a dollar sign
    // survives as a literal character instead of being expanded.
    expect($file)->toBe("VARIABLE={$line}")
        ->and(Dotenv::parse($file))->toBe(['VARIABLE' => $value]);
})->with([
    'plain' => ['https://feat.review.example.com', 'https://feat.review.example.com'],
    'space' => ['ESC Solutions', "'ESC Solutions'"],
    'double quotes and backslash' => ['He said "hi" \\o/', "'He said \"hi\" \\o/'"],
    'hash' => ['abc#123', "'abc#123'"],
    'dollar' => ['pa$$word', "'pa$\$word'"],
    'single quote' => ["O'Brien", "\"O'Brien\""],
    'single quote, double quote, backslash and dollar' => ["O'Brien \"x\" \\ \$5", "\"O'Brien \\\"x\\\" \\\\ \\\$5\""],
]);

test('replaces line breaks with spaces, so that each variable stays on its own line', function (): void {
    expect(new EnvironmentFileMerger()->merge('', ['MULTI_LINE' => "line one\nline two\r\nline three\rline four"]))
        ->toBe("MULTI_LINE='line one line two line three line four'");
});

test('is shared by the container', function (): void {
    expect(resolve(EnvironmentFileMerger::class))->toBe(resolve(EnvironmentFileMerger::class));
});
