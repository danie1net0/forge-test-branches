<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Ddr\ForgeTestBranches\Logger;
use Illuminate\Support\Facades\Log;

test('does not log info when the logging is disabled', function (): void {
    config([
        'forge-test-branches.logging.enabled' => false,
        'forge-test-branches.logging.channel' => 'forge-test-branches',
    ]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldNotReceive('info');

    Log::shouldReceive('channel')
        ->with('forge-test-branches')
        ->andReturn($channel);

    $logger = new Logger();
    $logger->info('test message');
});

test('does not log debug when the logging is disabled', function (): void {
    config([
        'forge-test-branches.logging.enabled' => false,
        'forge-test-branches.logging.channel' => 'forge-test-branches',
    ]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldNotReceive('debug');

    Log::shouldReceive('channel')
        ->with('forge-test-branches')
        ->andReturn($channel);

    $logger = new Logger();
    $logger->debug('test message');
});

test('logs info when the logging is enabled', function (): void {
    config([
        'forge-test-branches.logging.enabled' => true,
        'forge-test-branches.logging.channel' => 'forge-test-branches',
    ]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldReceive('info')
        ->once()
        ->with('test message', ['key' => 'value']);

    Log::shouldReceive('channel')
        ->with('forge-test-branches')
        ->andReturn($channel);

    $logger = new Logger();
    $logger->info('test message', ['key' => 'value']);
});

test('logs debug when the logging is enabled', function (): void {
    config([
        'forge-test-branches.logging.enabled' => true,
        'forge-test-branches.logging.channel' => 'forge-test-branches',
    ]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldReceive('debug')
        ->once()
        ->with('test message', []);

    Log::shouldReceive('channel')
        ->with('forge-test-branches')
        ->andReturn($channel);

    $logger = new Logger();
    $logger->debug('test message');
});

test('logs an error even when the logging is disabled', function (): void {
    config([
        'forge-test-branches.logging.enabled' => false,
        'forge-test-branches.logging.channel' => 'forge-test-branches',
    ]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldReceive('error')
        ->once()
        ->with('error message', ['error' => 'details']);

    Log::shouldReceive('channel')
        ->with('forge-test-branches')
        ->andReturn($channel);

    $logger = new Logger();
    $logger->error('error message', ['error' => 'details']);
});

test('logs a warning even when the logging is disabled', function (): void {
    config([
        'forge-test-branches.logging.enabled' => false,
        'forge-test-branches.logging.channel' => 'forge-test-branches',
    ]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldReceive('warning')
        ->once()
        ->with('warning message', []);

    Log::shouldReceive('channel')
        ->with('forge-test-branches')
        ->andReturn($channel);

    $logger = new Logger();
    $logger->warning('warning message');
});

test('is enabled and uses the channel of the package when the config has no logging section', function (): void {
    config(['forge-test-branches.logging' => []]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldReceive('info')->once()->with('test message', []);

    Log::shouldReceive('channel')->once()->with('forge-test-branches')->andReturn($channel);

    new Logger()->info('test message');
});

test('accepts any truthy value to enable the logging', function (): void {
    config(['forge-test-branches.logging.enabled' => 1]);

    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldReceive('info')->once()->with('test message', []);

    Log::shouldReceive('channel')->once()->andReturn($channel);

    new Logger()->info('test message');
});

test('is shared by the container', function (): void {
    expect(resolve(Logger::class))->toBe(resolve(Logger::class));
});
