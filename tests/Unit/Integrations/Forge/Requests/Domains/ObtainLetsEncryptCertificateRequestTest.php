<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Data\CertificateData;
use Ddr\ForgeTestBranches\Integrations\Forge\ForgeConnector;
use Ddr\ForgeTestBranches\Integrations\Forge\Requests\Domains\ObtainLetsEncryptCertificateRequest;
use Saloon\Http\Faking\{MockClient, MockResponse};

test('resolves the endpoint', function (): void {
    $request = new ObtainLetsEncryptCertificateRequest(123, 456, 10);

    expect($request->resolveEndpoint())->toBe('/servers/123/sites/456/domains/10/certificates');
});

test('uses the POST method', function (): void {
    $request = new ObtainLetsEncryptCertificateRequest(123, 456, 10);

    expect($request->getMethod()->value)->toBe('POST');
});

test('sends http-01 and an ecdsa key, and lets Forge activate the certificate once issued', function (): void {
    $request = new ObtainLetsEncryptCertificateRequest(123, 456, 10);

    expect($request->body()->all())->toBe([
        'type' => 'letsencrypt',
        'enable' => false,
        'letsencrypt' => ['verification_method' => 'http-01', 'key_type' => 'ecdsa'],
    ]);
});

test('accepts another verification method', function (): void {
    $request = new ObtainLetsEncryptCertificateRequest(123, 456, 10, 'dns-01');

    expect($request->body()->all())->toHaveKey('letsencrypt', ['verification_method' => 'dns-01', 'key_type' => 'ecdsa']);
});

test('accepts another key type', function (): void {
    $request = new ObtainLetsEncryptCertificateRequest(123, 456, 10, 'http-01', 'rsa');

    expect($request->body()->all())->toHaveKey('letsencrypt', ['verification_method' => 'http-01', 'key_type' => 'rsa']);
});

test('accepts a null active field while the certificate is being issued', function (): void {
    $mockClient = new MockClient([
        ObtainLetsEncryptCertificateRequest::class => MockResponse::make(forgeDocument(forgeResource('certificates', 5, forgeCertificateAttributes([
            'status' => 'installing',
            'request_status' => 'creating',
            'active' => null,
        ]))), 202),
    ]);

    $connector = new ForgeConnector('test-token', 'test-org');
    $connector->withMockClient($mockClient);

    $request = new ObtainLetsEncryptCertificateRequest(123, 456, 10);
    $certificate = $request->createDtoFromResponse($connector->send($request));

    expect($certificate->active)->toBeNull()
        ->and($certificate->isReady())->toBeFalse();
});

test('returns the CertificateData of the response', function (): void {
    $mockClient = new MockClient([
        ObtainLetsEncryptCertificateRequest::class => MockResponse::make(forgeDocument(forgeResource('certificates', 5, forgeCertificateAttributes([
            'status' => 'installing',
            'request_status' => 'creating',
            'active' => false,
        ]))), 202),
    ]);

    $connector = new ForgeConnector('test-token', 'test-org');
    $connector->withMockClient($mockClient);

    $request = new ObtainLetsEncryptCertificateRequest(123, 456, 10);
    $response = $connector->send($request);

    expect($request->createDtoFromResponse($response))->toBeInstanceOf(CertificateData::class)
        ->id->toBe(5)
        ->serverId->toBe(123)
        ->siteId->toBe(456)
        ->domainId->toBe(10)
        ->status->toBe('installing');
});
