<?php

declare(strict_types=1);

use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr17\RequestFactories;
use PsrDiscovery\Implementations\Psr17\ResponseFactories;
use PsrDiscovery\Implementations\Psr17\StreamFactories;
use PsrDiscovery\Implementations\Psr17\UploadedFileFactories;
use PsrDiscovery\Implementations\Psr17\UriFactories;

require_once __DIR__ . '/../../../Fixtures/typo3.php';

beforeEach(function (): void {
    foreach ([RequestFactories::class, ResponseFactories::class, StreamFactories::class, UploadedFileFactories::class, UriFactories::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'singleton', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

dataset('registries', [
    'RequestFactories' => [RequestFactories::class, RequestFactoryInterface::class, 'httpRequestFactory'],
    'ResponseFactories' => [ResponseFactories::class, ResponseFactoryInterface::class, 'httpResponseFactory'],
    'StreamFactories' => [StreamFactories::class, StreamFactoryInterface::class, 'httpStreamFactory'],
    'UploadedFileFactories' => [UploadedFileFactories::class, UploadedFileFactoryInterface::class, 'httpUploadedFileFactory'],
    'UriFactories' => [UriFactories::class, UriFactoryInterface::class, 'httpUriFactory'],
]);

it('keeps the default candidates when prefer() is the first call', function (string $registry): void {
    $registry::prefer('nyholm/psr7');

    $packages = array_keys($registry::candidates()->all());

    expect($packages[0] ?? null)->toBe('nyholm/psr7');
    expect($packages)->toContain('guzzlehttp/psr7');
})->with('registries');

it('keeps the default candidates when add() is the first call', function (string $registry): void {
    $registry::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    $packages = array_keys($registry::candidates()->all());

    expect($packages)->toContain('vendor/custom');
    expect($packages)->toContain('guzzlehttp/psr7');
})->with('registries');

it('reports the instance passed to use() through using()', function (string $registry, string $interface): void {
    $instance = mock($interface);
    $registry::use($instance);

    expect($registry::using())->toBe($instance);
})->with('registries');

it('makes Discover return the instance passed to use()', function (string $registry, string $interface, string $method): void {
    $instance = mock($interface);
    $registry::use($instance);

    expect(Discover::{$method}())->toBe($instance);
})->with('registries');

it('builds the TYPO3 factory for its own interface', function (string $registry, string $interface): void {
    expect($registry::candidates()->get('typo3/core')->build())->toBeInstanceOf($interface);
})->with([
    'UploadedFileFactories' => [UploadedFileFactories::class, UploadedFileFactoryInterface::class],
    'UriFactories' => [UriFactories::class, UriFactoryInterface::class],
]);
