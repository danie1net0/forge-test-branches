<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\EnvironmentFileMerger;
use Dotenv\Dotenv;

test('replaces the variables in place and keeps everything else', function (): void {
    $current = implode("\n", [
        '# Application',
        'APP_ENV=local',
        '',
        '  # APP_PORT=80',
        'APP_KEY=base64:abc==',
        'NOT_A_VARIABLE',
        'COLOR=red#',
        '',
    ]);

    expect(new EnvironmentFileMerger()->merge($current, ['APP_ENV' => 'staging', 'APP_PORT' => '8080', 'APP_URL' => 'https://a.test']))->toBe(implode("\n", [
        '# Application',
        'APP_ENV=staging',
        '',
        '  # APP_PORT=80',
        'APP_KEY=base64:abc==',
        'NOT_A_VARIABLE',
        'COLOR=red#',
        'APP_PORT=8080',
        'APP_URL=https://a.test',
    ]));
});

test('replaces the variable in whatever format it is written', function (string $current, string $expected): void {
    expect(new EnvironmentFileMerger()->merge($current, ['NAME' => 'new']))->toBe($expected);
})->with([
    'spaces' => ["  NAME = old\nB=1\n", "  NAME=new\nB=1\n"],
    'export' => ["export NAME=old\nB=1", "export NAME=new\nB=1"],
    'empty value' => ["NAME=\nB=1", "NAME=new\nB=1"],
    'double quotes over several lines' => ["NAME=\"one\n\\\"two\\\"\nB=2\"\nB=1", "NAME=new\nB=1"],
    'single quotes over several lines' => ["NAME='one\nB=2'\nB=1", "NAME=new\nB=1"],
    'quote that is never closed' => ["NAME=\"old\nB=1", "NAME=new\nB=1"],
    'comment after the value' => ["NAME=old # note\nB=1", "NAME=new # note\nB=1"],
    'comment after an empty value' => ["NAME= # note\nB=1", "NAME=new # note\nB=1"],
    'comment after a quoted value with a hash' => ["NAME=\"one # two\"  # note\nB=1", "NAME=new  # note\nB=1"],
    'hash inside the value' => ["NAME=old#1\nB=1", "NAME=new\nB=1"],
    'comment before a Windows line ending' => ["NAME=old # note\r\nB=1", "NAME=new # note\r\nB=1"],
    'repeated variable' => ["NAME=a\nB=1\nNAME=b", "NAME=new\nB=1\nNAME=new"],
    'Windows line endings' => ["NAME=old\r\nB=1\r\n", "NAME=new\r\nB=1\r\n"],
]);

test('does not mistake other text for the variable', function (string $current): void {
    expect(new EnvironmentFileMerger()->merge($current, ['NAME' => 'new']))->toBe("{$current}\nNAME=new");
})->with([
    'longer name' => ['APP_NAME=old'],
    'name as a prefix' => ['NAME_FULL=old'],
    'inside the value of another variable' => ["KEY=\"begin\nNAME=old\nend\""],
]);

test('writes only the new variables when the file is empty', function (): void {
    expect(new EnvironmentFileMerger()->merge('', ['A' => '1', 'B' => '2']))->toBe("A=1\nB=2");
});

test('gives the same file when merging the same variables again', function (): void {
    $variables = ['APP_ENV' => 'staging', 'MAIL_FROM' => "O'Brien \$5"];
    $file = new EnvironmentFileMerger()->merge("# Application\nAPP_ENV=local\n", $variables);

    expect(new EnvironmentFileMerger()->merge($file, $variables))->toBe($file);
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
