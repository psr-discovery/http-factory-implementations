# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

-   `prefer()` and `add()` no longer discard the default candidates when they are the first call made to a registry.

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
