<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Logger;
use Ddr\ForgeTestBranches\Services\EnvironmentBuilder;
use Ddr\ForgeTestBranches\Tests\Support\RecordingLogger;

beforeEach(function (): void {
    config([
        'forge-test-branches.forge_api_token' => 'fake-token',
        'forge-test-branches.organization' => 'test-org',
    ]);

    $builder = Mockery::mock(EnvironmentBuilder::class);
    $builder->shouldReceive('find')->andReturnNull();
    $this->app->instance(EnvironmentBuilder::class, $builder);

    $this->logger = new RecordingLogger();
    $this->app->instance(Logger::class, $this->logger);
});

test('rejeita requisição quando secret não está configurado', function (?string $secret): void {
    config(['forge-test-branches.webhook.secret' => $secret]);

    $this->postJson('/forge-test-branches/webhook', [], ['X-Gitlab-Event' => 'Push Hook'])
        ->assertForbidden();

    expect($this->logger->records)->toBe([['error', 'Webhook rejected: no secret configured. Set FORGE_WEBHOOK_SECRET.', []]]);
})->with([
    'missing' => [null],
    'empty' => [''],
]);

test('allows request when token matches secret', function (): void {
    config(['forge-test-branches.webhook.secret' => 'my-secret-token']);

    $this->postJson('/forge-test-branches/webhook', [], [
        'X-Gitlab-Event' => 'Push Hook',
        'X-Gitlab-Token' => 'my-secret-token',
    ])
        ->assertOk();
});

test('rejects request when token does not match secret', function (): void {
    config(['forge-test-branches.webhook.secret' => 'my-secret-token']);

    $this->postJson('/forge-test-branches/webhook', [], [
        'X-Gitlab-Event' => 'Push Hook',
        'X-Gitlab-Token' => 'wrong-token',
    ])
        ->assertUnauthorized();

    expect($this->logger->records)->toBe([['warning', 'Webhook rejected: invalid GitLab token', []]]);
});

test('rejects request when token is missing and secret is configured', function (): void {
    config(['forge-test-branches.webhook.secret' => 'my-secret-token']);

    $this->postJson('/forge-test-branches/webhook', [], ['X-Gitlab-Event' => 'Push Hook'])
        ->assertUnauthorized();
});

test('allows github request when signature is valid', function (): void {
    $secret = 'my-secret-token';
    config(['forge-test-branches.webhook.secret' => $secret]);

    $payload = json_encode(['ref' => 'feat/test', 'ref_type' => 'branch']);
    $signature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

    $this->call('POST', '/forge-test-branches/webhook', [], [], [], [
        'HTTP_X-GitHub-Event' => 'delete',
        'HTTP_X-Hub-Signature-256' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $payload)
        ->assertOk();
});

test('rejects github request when signature is invalid', function (): void {
    config(['forge-test-branches.webhook.secret' => 'my-secret-token']);

    $payload = json_encode(['ref' => 'feat/test', 'ref_type' => 'branch']);

    $this->call('POST', '/forge-test-branches/webhook', [], [], [], [
        'HTTP_X-GitHub-Event' => 'delete',
        'HTTP_X-Hub-Signature-256' => 'sha256=invalid-signature',
        'CONTENT_TYPE' => 'application/json',
    ], $payload)
        ->assertUnauthorized();

    expect($this->logger->records)->toBe([['warning', 'Webhook rejected: invalid GitHub signature', []]]);
});

test('rejects github request when signature is missing', function (array $signatureHeader): void {
    config(['forge-test-branches.webhook.secret' => 'my-secret-token']);

    $this->postJson('/forge-test-branches/webhook', ['ref' => 'feat/test'], [
        'X-GitHub-Event' => 'delete',
        ...$signatureHeader,
    ])
        ->assertUnauthorized();

    expect($this->logger->records)->toBe([['warning', 'Webhook rejected: missing GitHub signature', []]]);
})->with([
    'no header' => [[]],
    'empty header' => [['X-Hub-Signature-256' => '']],
]);
