# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.7.0] - 2026-12-13

### Added

-   `RequestFactories` and `StreamFactories` support `art4/requests-psr18-adapter` 1.0.1 to 1.2: the range is `^1.0.1` instead of `^1.3`. Those releases ship the same `Art4\Requests\Psr\HttpClient`. 1.0.0 stays out: it installs next to `psr/http-message` 2, where its stream class cannot be loaded.
-   `UriFactories` builds the URI factory of [`league/uri`](https://github.com/thephpleague/uri) `^6.4 | ^7.0` (`League\Uri\HttpFactory`, which 6.4.0 added) and of [`phrity/net-uri`](https://github.com/sirn-se/phrity-net-uri) `^1.0 | ^2.0`. Both rank last, after every package that ships the other factories too, so `Discover::httpUriFactory()` returns one of them only where it returned `null` before. The other five registries do not know the two packages.

## [1.6.0] - 2026-12-12

### Added

-   `ServerRequestFactories`, a registry for PSR-17's `ServerRequestFactoryInterface`, behind `Discover::httpServerRequestFactory()` and `Discover::httpServerRequestFactories()`. It builds the server request factory of `guzzlehttp/psr7`, `nyholm/psr7`, `http-interop/http-factory-guzzle`, `laminas/laminas-diactoros`, `slim/psr7`, `typo3/cms-core`, `nimbly/capsule`, `tuupola/http-factory` and `httpsoft/http-message`, in that order, and lists `neos/http-factories`, whose factory needs constructor arguments.

### Changed

-   Require `psr-discovery/discovery` `^1.4`, the release that added those two methods.

## [1.5.0] - 2026-12-12

### Added

-   Support for [`neos/http-factories`](https://github.com/neos/http-factories) `^7.0 | ^8.0 | ^9.0`, the PSR-17 factories of Neos Flow. It is the last candidate in every registry, so an application that had a factory discovered before keeps it. An application on Flow 7, which installs `guzzlehttp/psr7` 1, had none discovered and now gets these.

## [1.4.1] - 2026-12-09

### Changed

-   `typo3/cms-core` is supported at `^11.0 | ^12.0 | ^13.0 | ^14.0` instead of `^10.1 | ^11.0 | ^12.0 | ^13.0 | ^14.0`, and by `RequestFactories` at `^11.0` instead of `^10.1 | ^11.0`. Release 10 cannot be installed on PHP 8.2, which this package requires.
-   `http-interop/http-factory-guzzle` is supported at `^1.0` instead of `^0.2 | ^1.0`. Release 0.2 implements the `http-interop/http-factory` interfaces that came before PSR-17, so its factories are not PSR-17 factories.

## [1.4.0] - 2026-12-08

### Added

-   `RequestFactories` and `StreamFactories` now discover [`art4/requests-psr18-adapter`](https://github.com/Art4/WP-Requests-PSR18-Adapter) `^1.3` — [\@GautamMKGarg](https://github.com/GautamMKGarg) ([\#6](https://github.com/psr-discovery/http-factory-implementations/pull/6))
-   The stream factory discovered for `art4/requests-psr18-adapter` also creates streams from files and resources. The package does not implement `createStreamFromFile()` and `createStreamFromResource()` itself, so `StreamFactories` wraps it.

### Changed

-   Require `psr/http-message` `^1.1 || ^2.0`. This package now implements its `StreamInterface`.

## [1.3.0] - 2026-12-08

### Added

-   Every registry gains `using()`, which returns the instance set with `use()`. The matching `Discover` method (`Discover::httpRequestFactory()` and so on) now returns that instance instead of ignoring it.
-   Support for newer releases: `guzzlehttp/psr7` 3, `laminas/laminas-diactoros` 3, `nimbly/capsule` 3, and `typo3/cms-core` 13 and 14 (response, stream, uploaded-file and URI factories).

### Changed

-   Require `psr-discovery/discovery` `^1.3`, which is what makes `Discover` honour `use()`.
-   Removed the `nyholm/psr7` `^0.2.2` candidate. It was always overwritten by the `^1.0` entry for the same package, and that release cannot be installed on PHP 8.2.
-   Each registry's `singleton()` and the matching `Discover` method called with `singleton: true` now return the same instance. Each used to keep its own.
-   `add()`, `prefer()` and `set()` no longer clear an instance set with `use()`. It stays in use until `use(null)`.
-   Removed `zendframework/zend-diactoros`. It is abandoned in favour of `laminas/laminas-diactoros`, and no release of it can be installed on PHP 8.2, which this package requires.

### Fixed

-   `prefer()` and `add()` no longer discard the default candidates when they are the first call made to a registry.
-   The README's "Using a Specific Implementation" example passed a package name to `use()`, which accepts an instance.
-   For TYPO3, `UriFactories` and `UploadedFileFactories` built `TYPO3\CMS\Core\Http\StreamFactory`. They now build `UriFactory` and `UploadedFileFactory`.
-   `allCandidates()` and the plural `Discover` methods (`Discover::httpRequestFactories()` and so on) now reflect `add()`, `prefer()` and `set()` calls made after the list was first read.
-   The TYPO3 candidate was named `typo3/core`, which is not a package, so TYPO3 was never discovered. It is now `typo3/cms-core`.
-   `RequestFactories` offered `typo3/cms-core` `^12.0`, where `TYPO3\CMS\Core\Http\RequestFactory` needs a constructor argument and cannot be built. It now offers `^10.1 | ^11.0`. The other four registries are unaffected.

## [1.2.0] - 2024-12-05

### Changed

-   Bump minimum supported PHP version to 8.2.

## [1.1.1] - 2024-03-04

### Changed

-   Bump minimum supported PHP version to 8.1.

## [1.1.0] - 2024-03-04

### Added

-   Support `UploadedFileFactoryInterface` and `UriFactoryInterface` — [\@flavioheleno](https://github.com/flavioheleno) ([\#5](https://github.com/psr-discovery/http-factory-implementations/pull/5))

## [1.0.1] - 2023-04-26

### Fixed

-   Correct typo in `Http\Factory\Guzzle\ResponseFactory` reference — [\@stephenfrank](https://github.com/stephenfrank) ([\#1](https://github.com/psr-discovery/http-factory-implementations/pull/1))

## [1.0.0] - 2023-03-27

### Added

-   First release.
