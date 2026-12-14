**Lightweight library that discovers available [PSR-17 HTTP Factory](https://www.php-fig.org/psr/psr-17/) implementations by searching for a list of well-known packages that implement the relevant interface, and returns an instance of the first one that is found.**

![coverage](https://raw.githubusercontent.com/psr-discovery/http-factory-implementations/coverlint/coverage.svg)

This package is part of the [PSR Discovery](https://github.com/psr-discovery) utility suite, which also supports [PSR-20 Clocks](https://github.com/psr-discovery/clock-implementations), [PSR-18 HTTP Clients](https://github.com/psr-discovery/http-client-implementations), [PSR-16 Simple Caches](https://github.com/psr-discovery/simple-cache-implementations), [PSR-14 Event Dispatchers](https://github.com/psr-discovery/event-dispatcher-implementations), [PSR-11 Containers](https://github.com/psr-discovery/container-implementations), [PSR-6 Caches](https://github.com/psr-discovery/cache-implementations) and [PSR-3 Logs](https://github.com/psr-discovery/log-implementations).

This is largely intended for inclusion in libraries like SDKs that wish to support PSR-17 Factories without requiring hard dependencies on specific implementations or demanding extra configuration by users.

-   [Requirements](#requirements)
-   [Implementations](#implementations)
-   [Installation](#installation)
-   [Usage](#usage)
-   [Handling Failures](#handling-failures)
-   [Singletons](#singletons)
-   [Mocking Priority](#mocking-priority)
-   [Preferring an Implementation](#preferring-an-implementation)
-   [Using a Specific Implementation](#using-a-specific-implementation)

## Requirements

-   PHP 8.2+
-   Composer 2.0+

Successful discovery requires the presence of a compatible implementation in the host application. This library does not install any implementations for you.

## Implementations

The following `psr/http-factory-implementation` implementations are discovered and instantiated automatically:

-   [art4/requests-psr18-adapter](https://github.com/Art4/WP-Requests-PSR18-Adapter) ^1.0.1 (request and stream factories)
-   [guzzlehttp/psr7](https://github.com/guzzle/psr7) ^2.0 | ^3.0
-   [http-interop/http-factory-guzzle](https://github.com/http-interop/http-factory-guzzle) ^1.0
-   [httpsoft/http-message](https://github.com/httpsoft/http-message) ^1.0.4
-   [laminas/laminas-diactoros](https://github.com/laminas/laminas-diactoros) ^2.0 | ^3.0
-   [league/uri](https://github.com/thephpleague/uri) ^6.4 | ^7.0 (URI factories)
-   [neos/http-factories](https://github.com/neos/http-factories) ^7.0 | ^8.0 | ^9.0 (all but server request factories)
-   [nimbly/capsule](https://github.com/nimbly/Capsule) ^2.0 | ^3.0
-   [nyholm/psr7](https://github.com/Nyholm/psr7) ^1.0
-   [phrity/net-uri](https://github.com/sirn-se/phrity-net-uri) ^1.0 | ^2.0 (URI factories)
-   [slim/psr7](https://github.com/slimphp/Slim-Psr7) ^1.0
-   [tuupola/http-factory](https://github.com/tuupola/http-factory) ^1.0.2
-   [typo3/cms-core](https://github.com/TYPO3-CMS/core) ^11.0 | ^12.0 | ^13.0 | ^14.0 (request factories: ^11.0)

The following implementations can be discovered, but require manual instantiation due to their configuration requirements:

-   [neos/http-factories](https://github.com/neos/http-factories) ^7.0 | ^8.0 | ^9.0 (server request factories)

The following mock implementations are also available:

-   [psr-mock/http-factory-implementation](https://github.com/psr-mock/http-factory-implementation) ^1.0 (request, response and stream factories)

If [a particular implementation](https://packagist.org/providers/psr/http-factory-implementation) is missing that you'd like to see, please open a pull request adding support.

## Installation

```bash
composer require psr-discovery/http-factory-implementations
```

## Usage

```php
use PsrDiscovery\Discover;

// Returns a PSR-17 RequestFactoryInterface instance
$requestFactory = Discover::httpRequestFactory();

// Returns a PSR-17 ResponseFactoryInterface instance
$responseFactory = Discover::httpResponseFactory();

// Returns a PSR-17 ServerRequestFactoryInterface instance
$serverRequestFactory = Discover::httpServerRequestFactory();

// Returns a PSR-17 StreamFactoryInterface instance
$streamFactory = Discover::httpStreamFactory();

// Returns a PSR-17 UploadedFileFactoryInterface instance
$uploadedFileFactory = Discover::httpUploadedFileFactory();

// Returns a PSR-17 UriFactoryInterface instance
$uriFactory = Discover::httpUriFactory();

// Returns a PSR-7 RequestInterface instance
$request = $requestFactory->createRequest('GET', 'https://example.com');
```

`Discover::httpServerRequestFactory()` is available from release 1.6 of this package. A server request factory creates an empty `ServerRequestInterface` from the method, URI and server parameters you pass it. It does not read the current request from PHP's superglobals.

## Handling Failures

If the library is unable to discover a suitable PSR-17 implementation, the relevant discovery method, such as `Discover::httpRequestFactory()`, will simply return `null`. This allows you to handle the failure gracefully, for example by falling back to a default implementation.

Example:

```php
use PsrDiscovery\Discover;

$requestFactory = Discover::httpRequestFactory();

if ($requestFactory === null) {
    // No suitable HTTP RequestFactory implementation was discovered.
    // Fall back to a default implementation.
    $requestFactory = new DefaultRequestFactory();
}
```

## Singletons

By default, the six discovery methods, such as `Discover::httpRequestFactory()`, will always return a new instance of the discovered implementation. If you wish to use a singleton instance instead, simply pass `true` to the `$singleton` parameter of the discovery method.

Example:

```php
use PsrDiscovery\Discover;

// $httpResponseFactory1 !== $httpResponseFactory2 (default)
$httpResponseFactory1 = Discover::httpResponseFactory();
$httpResponseFactory2 = Discover::httpResponseFactory();

// $httpResponseFactory1 === $httpResponseFactory2
$httpResponseFactory1 = Discover::httpResponseFactory(singleton: true);
$httpResponseFactory2 = Discover::httpResponseFactory(singleton: true);
```

## Mocking Priority

This library will give priority to searching for a known, available mocking library before searching for a real implementation. This is to allow for easier testing of code that uses this library.

The expectation is that these mocking libraries will always be installed as development dependencies, and therefore if they are available, they are intended to be used.

## Preferring an Implementation

If you wish to prefer a specific implementation over others, you can `prefer()` it by package name:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr17\RequestFactories;

// Prefer a specific implementation of PSR-17 over others.
RequestFactories::prefer('nyholm/psr7');

// Return an instance of Nyholm\Psr7\Factory\Psr17Factory,
// or the next available from the list of candidates,
// Returns null if none are discovered.
$factory = Discover::httpRequestFactory();
```

In this case, this will cause the `httpRequestFactory()` method to return the preferred implementation if it is available, otherwise, it will fall back to the default behavior. The same applies to `httpResponseFactory()`, `httpServerRequestFactory()`, `httpStreamFactory()`, `httpUploadedFileFactory()` and `httpUriFactory()` when their relevant classes are configured similarly.

Note that assigning a preferred implementation will give it priority over the default preference of mocking libraries.

## Using a Specific Implementation

If you wish to skip discovery and supply the implementation yourself, pass an instance to `use()`:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr17\ResponseFactories;

// Use this instance instead of discovering one.
ResponseFactories::use(new \Nyholm\Psr7\Factory\Psr17Factory());

// Returns the instance passed to use().
$factory = Discover::httpResponseFactory();

// Pass null to return to normal discovery.
ResponseFactories::use(null);
```

The `httpResponseFactory()` method returns that same instance on every call, with or without `singleton: true`, until you pass `null` to `use()`. `ResponseFactories::using()` returns the instance currently in use, or `null`. The same applies to `RequestFactories`, `ServerRequestFactories`, `StreamFactories`, `UploadedFileFactories` and `UriFactories` with their own discovery methods.

---

This library is not produced or endorsed by, or otherwise affiliated with, the PHP-FIG.
