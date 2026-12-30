<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Commands\Concerns\ResolvesForgeDependencies;
use Ddr\ForgeTestBranches\Exceptions\ConfigurationException;
use Illuminate\Console\{Command, OutputStyle};
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

beforeEach(function (): void {
    $this->output = new BufferedOutput();

    $this->command = new class() extends Command {
        use ResolvesForgeDependencies;

        /** @param class-string $class */
        public function resolve(string $class): ?object
        {
            return $this->resolveOrFail($class);
        }
    };

    $this->command->setLaravel($this->app);
    $this->command->setOutput(new OutputStyle(new ArrayInput([]), $this->output));
});

test('returns the service resolved by the container', function (): void {
    $service = new stdClass();
    $this->app->instance('service', $service);

    expect($this->command->resolve('service'))->toBe($service)
        ->and($this->output->fetch())->toBe('');
});

test('prints the configuration error in one line and returns null', function (): void {
    $this->app->bind('service', fn (): never => throw ConfigurationException::missingToken());

    expect($this->command->resolve('service'))->toBeNull()
        ->and($this->output->fetch())->toBe(
            'Configuration error: Forge API token not configured. Set FORGE_API_TOKEN in your .env file.' . PHP_EOL
        );
});

test('does not hide other exceptions', function (): void {
    $this->app->bind('service', fn (): never => throw new LogicException('Unexpected'));

    expect(fn (): ?object => $this->command->resolve('service'))->toThrow(LogicException::class, 'Unexpected');
});
