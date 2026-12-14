<?php

declare(strict_types=1);

use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
use Psr\Http\Message\{RequestFactoryInterface, ResponseFactoryInterface, ServerRequestFactoryInterface, StreamFactoryInterface, UploadedFileFactoryInterface, UriFactoryInterface};
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr17\{RequestFactories, ResponseFactories, ServerRequestFactories, StreamFactories, UploadedFileFactories, UriFactories};

require_once __DIR__ . '/../../../Fixtures/typo3.php';

beforeEach(function (): void {
    foreach ([RequestFactories::class, ResponseFactories::class, ServerRequestFactories::class, StreamFactories::class, UploadedFileFactories::class, UriFactories::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

dataset('registries', [
    'RequestFactories' => [RequestFactories::class, RequestFactoryInterface::class, 'httpRequestFactory'],
    'ResponseFactories' => [ResponseFactories::class, ResponseFactoryInterface::class, 'httpResponseFactory'],
    'ServerRequestFactories' => [ServerRequestFactories::class, ServerRequestFactoryInterface::class, 'httpServerRequestFactory'],
    'StreamFactories' => [StreamFactories::class, StreamFactoryInterface::class, 'httpStreamFactory'],
    'UploadedFileFactories' => [UploadedFileFactories::class, UploadedFileFactoryInterface::class, 'httpUploadedFileFactory'],
    'UriFactories' => [UriFactories::class, UriFactoryInterface::class, 'httpUriFactory'],
]);

dataset('registries that build neos/http-factories', [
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
    expect($registry::candidates()->get('typo3/cms-core')?->build())->toBeInstanceOf($interface);
})->with('registries');

it('adds to the list allCandidates() already returned', function (string $registry): void {
    $all = $registry::allCandidates();

    $registry::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
})->with('registries');

it('replaces the list allCandidates() already returned when set() is called', function (string $registry): void {
    $all = $registry::allCandidates();

    $registry::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('guzzlehttp/psr7'))->toBeFalse();
})->with('registries');

it('reorders the list allCandidates() already returned when prefer() is called', function (string $registry): void {
    $all = $registry::allCandidates();

    $registry::prefer('nyholm/psr7');

    expect(array_key_first($all->all()))->toBe('nyholm/psr7');
})->with('registries');

it('shares its singleton with Discover', function (string $registry, string $interface, string $method): void {
    $registry::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock($interface)),
    ]));

    expect($registry::singleton())->toBe(Discover::{$method}(singleton: true));
})->with('registries');

it('keeps the instance passed to use() when its candidates change', function (string $registry, string $interface, string $method): void {
    $instance = mock($interface);
    $registry::use($instance);

    $registry::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    $registry::prefer('vendor/custom');
    $registry::set(CandidatesCollection::create());

    expect($registry::using())->toBe($instance);
})->with('registries');

dataset('installed implementations', [
    'guzzlehttp/psr7',
    'nyholm/psr7',
    'http-interop/http-factory-guzzle',
    'laminas/laminas-diactoros',
    'slim/psr7',
    'nimbly/capsule',
    'tuupola/http-factory',
    'httpsoft/http-message',
]);

it('lists its candidates in priority order', function (string $registry, bool $hasMock, bool $hasRequestsAdapter, bool $buildsNeos, bool $hasUriLibraries): void {
    $packages = [
        'guzzlehttp/psr7',
        'nyholm/psr7',
        'http-interop/http-factory-guzzle',
        'laminas/laminas-diactoros',
        'slim/psr7',
        'typo3/cms-core',
        'nimbly/capsule',
        'tuupola/http-factory',
        'httpsoft/http-message',
    ];

    expect(array_keys($registry::candidates()->all()))->toBe([
        ...($hasMock ? ['psr-mock/http-factory-implementation'] : []),
        ...$packages,
        ...($hasRequestsAdapter ? ['art4/requests-psr18-adapter'] : []),
        ...($buildsNeos ? ['neos/http-factories'] : []),
        ...($hasUriLibraries ? ['league/uri', 'phrity/net-uri'] : []),
    ]);
})->with([
    'RequestFactories' => [RequestFactories::class, true, true, true, false],
    'ResponseFactories' => [ResponseFactories::class, true, false, true, false],
    'ServerRequestFactories' => [ServerRequestFactories::class, false, false, false, false],
    'StreamFactories' => [StreamFactories::class, true, true, true, false],
    'UploadedFileFactories' => [UploadedFileFactories::class, false, false, true, false],
    'UriFactories' => [UriFactories::class, false, false, true, true],
]);

it('appends the candidates that need configuration in allCandidates()', function (string $registry, array $listed): void {
    expect(array_keys($registry::allCandidates()->all()))->toBe([
        ...array_keys($registry::candidates()->all()),
        ...$listed,
    ]);
})->with([
    'RequestFactories' => [RequestFactories::class, []],
    'ResponseFactories' => [ResponseFactories::class, []],
    'ServerRequestFactories' => [ServerRequestFactories::class, ['neos/http-factories']],
    'StreamFactories' => [StreamFactories::class, []],
    'UploadedFileFactories' => [UploadedFileFactories::class, []],
    'UriFactories' => [UriFactories::class, []],
]);

it('gives every candidate a version constraint Composer can parse', function (string $registry): void {
    $parser = new VersionParser();

    foreach ($registry::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
})->with('registries');

it('discovers and builds each implementation installed for development', function (string $registry, string $interface, string $method, string $package): void {
    $candidate = $registry::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    $registry::prefer($package);

    expect($built)->toBeInstanceOf($interface)
        ->and(Discover::{$method}())->toBeInstanceOf($built::class);
})->with('registries')->with('installed implementations');

it('discovers and builds neos/http-factories in the five registries that build it', function (string $registry, string $interface, string $method): void {
    $candidate = $registry::candidates()->get('neos/http-factories');

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    $registry::prefer('neos/http-factories');

    expect($built)->toBeInstanceOf($interface)
        ->and(Discover::{$method}())->toBeInstanceOf($built::class);
})->with('registries that build neos/http-factories');

it('creates a server request with each implementation installed for development', function (string $package): void {
    $factory = ServerRequestFactories::candidates()->get($package)?->build();

    expect($factory)->toBeInstanceOf(ServerRequestFactoryInterface::class);

    $request = $factory->createServerRequest('POST', 'https://example.com/path', ['REMOTE_ADDR' => '192.0.2.1']);

    expect($request->getMethod())->toBe('POST')
        ->and((string) $request->getUri())->toBe('https://example.com/path')
        ->and($request->getServerParams())->toBe(['REMOTE_ADDR' => '192.0.2.1']);
})->with('installed implementations');

it('discovers and builds psr-mock/http-factory-implementation in the three registries that offer it', function (string $registry, string $interface, string $method): void {
    $candidate = $registry::candidates()->get('psr-mock/http-factory-implementation');

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    $registry::prefer('psr-mock/http-factory-implementation');

    expect($built)->toBeInstanceOf($interface)
        ->and(Discover::{$method}())->toBeInstanceOf($built::class);
})->with([
    'RequestFactories' => [RequestFactories::class, RequestFactoryInterface::class, 'httpRequestFactory'],
    'ResponseFactories' => [ResponseFactories::class, ResponseFactoryInterface::class, 'httpResponseFactory'],
    'StreamFactories' => [StreamFactories::class, StreamFactoryInterface::class, 'httpStreamFactory'],
]);

it('discovers and builds art4/requests-psr18-adapter in the two registries that offer it', function (string $registry, string $interface, string $method): void {
    $candidate = $registry::candidates()->get('art4/requests-psr18-adapter');

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    $registry::prefer('art4/requests-psr18-adapter');

    expect($built)->toBeInstanceOf($interface)
        ->and(Discover::{$method}())->toBeInstanceOf($built::class);
})->with([
    'RequestFactories' => [RequestFactories::class, RequestFactoryInterface::class, 'httpRequestFactory'],
    'StreamFactories' => [StreamFactories::class, StreamFactoryInterface::class, 'httpStreamFactory'],
]);

it('creates streams from files and resources with the art4/requests-psr18-adapter stream factory', function (): void {
    $factory = StreamFactories::candidates()->get('art4/requests-psr18-adapter')?->build();

    expect($factory)->toBeInstanceOf(StreamFactoryInterface::class)
        ->and((string) $factory->createStream('content'))->toBe('content')
        ->and((string) $factory->createStreamFromFile(__FILE__))->toStartWith('<?php')
        ->and($factory->createStreamFromResource(fopen(__FILE__, 'rb'))->read(5))->toBe('<?php');
});

it('offers art4/requests-psr18-adapter from 1.0.1, which keeps out the psr/http-message 2 it cannot load', function (string $registry): void {
    $version = $registry::candidates()->get('art4/requests-psr18-adapter')?->getVersion() ?? '';

    expect(Semver::satisfies('1.0.1', $version))->toBeTrue()
        ->and(Semver::satisfies('1.5.0', $version))->toBeTrue()
        ->and(Semver::satisfies('1.0.0', $version))->toBeFalse()
        ->and(Semver::satisfies('2.0.0', $version))->toBeFalse();
})->with([RequestFactories::class, StreamFactories::class]);

it('discovers and builds a URI library in the URI registry', function (string $package): void {
    $candidate = UriFactories::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    UriFactories::prefer($package);

    expect($built)->toBeInstanceOf(UriFactoryInterface::class)
        ->and(Discover::httpUriFactory())->toBeInstanceOf($built::class)
        ->and((string) $built->createUri('https://example.com/path?q=1'))->toBe('https://example.com/path?q=1');
})->with(['league/uri', 'phrity/net-uri']);

it('offers a URI library in the URI registry only', function (string $registry, string $package): void {
    expect($registry::allCandidates()->has($package))->toBeFalse();
})->with([RequestFactories::class, ResponseFactories::class, ServerRequestFactories::class, StreamFactories::class, UploadedFileFactories::class])->with(['league/uri', 'phrity/net-uri']);

it('ranks the URI libraries after every package that ships the other factories too', function (): void {
    expect(\array_slice(array_keys(UriFactories::candidates()->all()), -2))->toBe(['league/uri', 'phrity/net-uri']);
});

it('offers league/uri from 6.4, the first release with a PSR-17 factory', function (): void {
    $version = UriFactories::candidates()->get('league/uri')?->getVersion() ?? '';

    expect(Semver::satisfies('6.4.0', $version))->toBeTrue()
        ->and(Semver::satisfies('7.10.1', $version))->toBeTrue()
        ->and(Semver::satisfies('6.3.0', $version))->toBeFalse();
});

it('offers the TYPO3 request factory only where it needs no constructor argument', function (): void {
    $version = RequestFactories::candidates()->get('typo3/cms-core')?->getVersion() ?? '';

    expect(Semver::satisfies('11.5.41', $version))->toBeTrue()
        ->and(Semver::satisfies('12.4.45', $version))->toBeFalse();
});

it('offers typo3/cms-core only at the releases that install on PHP 8.2', function (string $registry): void {
    $version = $registry::candidates()->get('typo3/cms-core')?->getVersion() ?? '';

    expect(Semver::satisfies('11.5.41', $version))->toBeTrue()
        ->and(Semver::satisfies('10.4.37', $version))->toBeFalse();
})->with('registries');

it('offers http-interop/http-factory-guzzle only from its first PSR-17 release', function (string $registry): void {
    $version = $registry::candidates()->get('http-interop/http-factory-guzzle')?->getVersion() ?? '';

    expect(Semver::satisfies('1.2.1', $version))->toBeTrue()
        ->and(Semver::satisfies('0.2.0', $version))->toBeFalse();
})->with('registries');

it('offers neos/http-factories only at the releases that install on PHP 8.2', function (string $registry): void {
    $version = $registry::allCandidates()->get('neos/http-factories')?->getVersion() ?? '';

    expect(Semver::satisfies('7.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('9.2.5', $version))->toBeTrue()
        ->and(Semver::satisfies('6.3.21', $version))->toBeFalse();
})->with('registries');

it('returns the same candidates collection on every call', function (string $registry, string $interface, string $method): void {
    expect($registry::candidates())->toBe($registry::candidates())
        ->and($registry::allCandidates())->toBe($registry::allCandidates());
})->with('registries');

it('discovers a candidate passed to add() once it is preferred', function (string $registry, string $interface, string $method): void {
    $instance = mock($interface);
    $registry::add(CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance));
    $registry::prefer('pestphp/pest');

    expect($registry::discover())->toBe($instance);
})->with('registries');

it('discovers only from the candidates passed to set()', function (string $registry, string $interface, string $method): void {
    $instance = mock($interface);
    $registry::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance),
    ]));

    expect($registry::discover())->toBe($instance);
})->with('registries');

it('discovers nothing when no candidate is installed', function (string $registry, string $interface, string $method): void {
    $registry::set(CandidatesCollection::create([
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($registry::discover())->toBeNull()
        ->and($registry::singleton())->toBeNull();
})->with('registries');

it('builds a new instance on every discover() call', function (string $registry, string $interface, string $method): void {
    $registry::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock($interface)),
    ]));

    expect($registry::discover())->toBeInstanceOf($interface)->not->toBe($registry::discover());
})->with('registries');

it('returns one instance from singleton()', function (string $registry, string $interface, string $method): void {
    $registry::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock($interface)),
    ]));

    expect($registry::singleton())->toBeInstanceOf($interface)->toBe($registry::singleton());
})->with('registries');

it('returns the instance passed to use() from discover() and singleton()', function (string $registry, string $interface, string $method): void {
    $instance = mock($interface);
    $registry::use($instance);

    expect($registry::discover())->toBe($instance)
        ->and($registry::singleton())->toBe($instance);
})->with('registries');

it('returns to discovery when use() is given null', function (string $registry, string $interface, string $method): void {
    $discovered = mock($interface);
    $registry::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $discovered),
    ]));
    $registry::use(mock($interface));
    $registry::use(null);

    expect($registry::using())->toBeNull()
        ->and($registry::discover())->toBe($discovered);
})->with('registries');

it('lists the installed candidates through discoveries()', function (string $registry, string $interface, string $method): void {
    $registry::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => new stdClass()),
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), $registry::discoveries());

    expect($packages)->toContain('pestphp/pest')->not->toContain('vendor/missing');
})->with('registries');
