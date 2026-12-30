<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\RemoteBranchResolver;
use Illuminate\Process\{FakeProcessResult, PendingProcess};
use Illuminate\Support\Facades\Process;

beforeEach(function (): void {
    config([
        'forge-test-branches.git.provider' => 'gitlab',
        'forge-test-branches.git.repository' => 'user/repo',
    ]);
});

test('reads the remote branches with git ls-remote', function (): void {
    Process::fake([
        '*' => new FakeProcessResult(output: "abc123\trefs/heads/main\nwarning: redirecting\ndef456\trefs/heads/feat/login\n"),
    ]);

    $resolver = new RemoteBranchResolver();

    expect($resolver->resolve())->toBe(['main', 'feat/login']);
});

test('tries SSH when HTTPS fails', function (): void {
    $calls = 0;

    Process::fake(function () use (&$calls): FakeProcessResult {
        $calls++;

        if ($calls === 1) {
            return new FakeProcessResult(exitCode: 128);
        }

        return new FakeProcessResult(output: "abc123\trefs/heads/main\n");
    });

    $resolver = new RemoteBranchResolver();

    expect($resolver->resolve())->toBe(['main']);
});

test('returns null when both protocols fail', function (): void {
    Process::fake([
        '*' => new FakeProcessResult(exitCode: 128),
    ]);

    $resolver = new RemoteBranchResolver();

    expect($resolver->resolve())->toBeNull();
});

test('returns null for an unsupported provider', function (): void {
    config(['forge-test-branches.git.provider' => 'unsupported']);

    Process::fake();

    $resolver = new RemoteBranchResolver();

    expect($resolver->resolve())->toBeNull();
    Process::assertNothingRan();
});

test('uses the host of each provider', function (string $provider, string $expectedHost): void {
    config(['forge-test-branches.git.provider' => $provider]);

    Process::fake([
        '*' => new FakeProcessResult(output: "abc123\trefs/heads/main\n"),
    ]);

    $resolver = new RemoteBranchResolver();

    expect($resolver->resolve())->toBe(['main']);

    Process::assertRan(fn (PendingProcess $process): bool => str_contains($process->command, $expectedHost));
})->with([
    ['github', 'github.com'],
    ['gitlab', 'gitlab.com'],
    ['bitbucket', 'bitbucket.org'],
]);

test('returns an empty array when the repository has no branches', function (): void {
    Process::fake([
        '*' => new FakeProcessResult(output: ''),
    ]);

    $resolver = new RemoteBranchResolver();

    expect($resolver->resolve())->toBe([]);
});

test('is shared by the container', function (): void {
    expect(resolve(RemoteBranchResolver::class))->toBe(resolve(RemoteBranchResolver::class));
});
