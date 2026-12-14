# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`psr-discovery/http-factory-implementations` is the PSR-17 (HTTP Factories) candidate registry of the [PSR Discovery](https://github.com/psr-discovery) suite: an ordered list of known `psr/http-factory-implementation` packages, each with a version constraint and a closure that builds it. It holds no discovery logic. The engine (`PsrDiscovery\Discover`, `CandidatesCollection`, `CandidateEntity`, the abstract `Implementation`) lives in the separate `psr-discovery/discovery` repo, required here as `^1.4` and read from `vendor/psr-discovery/discovery`.

The other seven `*-implementations` repos share this layout, tooling and config file for file. `psr-discovery/all` is a metapackage that requires all eight.

## Commands

```bash
composer install
composer test            # pest, phpstan, psalm, rector (dry run), phpcs (dry run), in that order
composer pest            # tests only, random order
composer pest:coverage   # fails below 90% line coverage, writes coverage/clover.xml; needs pcov or xdebug
composer pest:mutate     # mutation testing, not part of composer test
vendor/bin/pest tests/Unit/Implementations/Psr17/FactoriesTest.php
vendor/bin/pest --filter "keeps the default candidates"
composer phpstan         # level max + strict rules
composer psalm           # errorLevel 1
composer rector          # dry run; composer rector:fix applies
composer phpcs           # src and tests, dry run; composer phpcs:fix applies
```

- Tests are in `tests/Unit/Implementations/Psr17/FactoriesTest.php` and run against all six registries through the `registries` dataset. The registries and `Discover` keep process-global static state and Pest runs in random order, so `beforeEach` resets both by reflection. `tests/Fixtures/typo3.php` declares stand-ins for TYPO3's six factory classes, so those builders can run without `typo3/cms-core` installed. They prove the class names and interfaces, not the constructors. The two adapter classes have their own tests in `tests/Unit/Adapters/Psr17/`; `tests/Fixtures/BrokenStream.php` is a stream wrapper whose reads and writes fail.
- The implementations the registry can build are dev dependencies, so the suite runs the real builders. For each package in the `installed implementations` dataset, a test builds the candidate, prefers it, and expects `Discover::httpRequestFactory()` to return the same class. That fails for a wrong class name, a wrong constructor call, and a version range that excludes the installed release. `art4/requests-psr18-adapter` is in two registries only, so it has its own tests instead, which also create streams from a file and a resource through the adapter. `league/uri` and `phrity/net-uri` are in `UriFactories` only and have their own test, which also creates a URI. `league/uri` is installed with or without its `require-dev` entry, because Psalm's `amphp/socket` requires it; the lowest install resolves 6.5.0, so 6.4.0 is never built here. `neos/http-factories` has its own test for the five registries that build it, and `psr-mock/http-factory-implementation` for the three that offer it. Another test creates a server request with each installed implementation. Not covered this way: `typo3/cms-core`, a full CMS that the fixture stands in for; and the candidates that need configuration, which are never built. `http-interop/http-factory-guzzle` and `neos/http-factories` both stop at `guzzlehttp/psr7` 2, so the install is held there and this suite never builds the Guzzle candidate against release 3; the integration tests do, in the applications that install it.
- `composer.lock` is gitignored, so installs always resolve the newest versions the constraints allow.
- `mise.toml` pins PHP 8.2, the version CI lints and analyses on. Run `mise trust` once in this checkout.
- php-cs-fixer formats `src/` and `tests/`. Rector, PHPStan and Psalm only look at `src/`.
- `composer pest:coverage` fails below 90% line coverage and writes the Clover report CI reads, `coverage/clover.xml` (gitignored). The suite covers every line of `src/`; the minimum leaves a contribution some room and is not the target. `composer pest:mutate` runs Pest's mutation testing and is not part of `composer test` or CI.
- `phpunit.xml.dist` fails the run on a risky test and on a warning raised by this repo's own code. Pest 3 ignores PHPUnit's `failOnDeprecation`: a test that triggers a deprecation is counted as `deprecated` and the exit code stays 0. `vendor/bin/pest --display-deprecations` shows where each one comes from. On PHP 8.4 and newer, older releases of the implementations raise some.
- CI (`.github/workflows/ci.yml`) runs on pull requests and pushes to `1.x`: the tests on PHP 8.2, 8.3, 8.4, 8.5 and 8.6, each with the lowest and the highest versions the constraints allow; then on PHP 8.2 the coverage job, PHPStan, Psalm, Rector, php-cs-fixer, `composer validate --strict` and `composer-normalize --dry-run` (keep `composer.json` in normalized key order). That last command is the standalone `ergebnis/composer-normalize` tool, which `setup-php` installs in CI; it is not a dev dependency, so it is not in `vendor/bin`. A last job, `Required`, fails unless every other job succeeded. It is the only status check branch protection on `1.x` requires, so the job matrix can change without touching the protection rules. On pull requests one more job, `Integration`, calls the workflow of `psr-discovery/integration-tests` with the pull request's commit: it installs that commit into applications built on Laravel, Symfony, the Auth0 SDK and others, on each of those PHP versions, and checks what is discovered there. `Required` does not wait for it, so a failure there informs the review and does not block the merge. A second call of that workflow, the `Tempest` job, does block: it runs on pull requests and on pushes, only the `tempest*` scenarios and only on PHP 8.4, 8.5 and 8.6, and `Required` waits for it. Tempest is the one framework that requires this package: `tempest/http-client` has in every release since 1.0.0. It passes `Discover::httpUriFactory()`, `httpRequestFactory()` and `httpStreamFactory()` to constructor parameters that do not accept `null`, and its mock client builds responses with `httpResponseFactory()`, so a change here that makes one of them return another factory, or none, reaches every Tempest application on its next `composer update`. A change that is meant to alter what those scenarios expect turns the job red too, and the scenario can follow only after a release: an administrator merges that one past the check. The `Schedule` job of the called workflow is part of the call, so a disabled schedule in `integration-tests` fails it as well.
- The `Coverage` job runs `composer pest:coverage` and passes the Clover report to `evansims/coverlint`, which writes the job summary and fails the job below 90%. Its weights count lines only, so its score is the line coverage Pest prints. The step also runs after a failed test run, as long as a report was written. The action is pinned to the commit of a release, which pins the binary it downloads too; Dependabot moves the pin. On a push to `1.x` the `Coverage badge` job commits the badge coverlint drew as `coverage.svg` to the orphan `coverlint` branch, and the README shows that file. `Required` does not wait for that job.
- The dev tools are the newest majors that run on PHP 8.2: Pest 3 (PHPUnit 11), PHPStan 2, Psalm 7, Rector 2 and php-cs-fixer 3. Pest 4 needs PHP 8.3. Checked on PHP 8.6: pest, phpstan, psalm and rector work, and php-cs-fixer stops because it knows PHP syntax only up to 8.5 (`PHP_CS_FIXER_IGNORE_ENV=1` overrides that).

## Architecture

Unlike its siblings, this repo has six registries, one per PSR-17 interface, in `src/Implementations/Psr17/`:

| Registry | Interface | Core methods |
|---|---|---|
| `RequestFactories` | `RequestFactoryInterface` | `Discover::httpRequestFactory()` / `httpRequestFactories()` |
| `ResponseFactories` | `ResponseFactoryInterface` | `Discover::httpResponseFactory()` / `httpResponseFactories()` |
| `ServerRequestFactories` | `ServerRequestFactoryInterface` | `Discover::httpServerRequestFactory()` / `httpServerRequestFactories()` |
| `StreamFactories` | `StreamFactoryInterface` | `Discover::httpStreamFactory()` / `httpStreamFactories()` |
| `UploadedFileFactories` | `UploadedFileFactoryInterface` | `Discover::httpUploadedFileFactory()` / `httpUploadedFileFactories()` |
| `UriFactories` | `UriFactoryInterface` | `Discover::httpUriFactory()` / `httpUriFactories()` |

The six files are copies that differ only in the interface, the builder class names and the `Discover` methods they call, so a change to one almost always has to be made in all six. Their interfaces in `src/Contracts/Implementations/Psr17/` extend a shared `FactoriesContract` and add only the four typed methods (`discover()`, `singleton()`, `use()`, `using()`).

Five candidates are not the same in all six. `neos/http-factories` is built by five and only listed by `ServerRequestFactories`: its server request factory needs a URI factory as a constructor argument, its default user agent reads the constant `FLOW_VERSION_BRANCH`, and `createServerRequest()` calls a helper from `neos/flow`, which the package does not require. `psr-mock/http-factory-implementation` is offered by `RequestFactories`, `ResponseFactories` and `StreamFactories`, the three factories it ships. `art4/requests-psr18-adapter` is offered by `RequestFactories` and `StreamFactories`, because its `HttpClient` implements just those two factory interfaces. Its range starts at 1.0.1: 1.0.0 does not constrain `psr/http-message`, so it installs next to release 2, and there loading its stream class is a fatal error, which no builder can catch. Its `createStreamFromFile()` and `createStreamFromResource()` throw, so the `StreamFactories` builder wraps it in `PsrDiscovery\Adapters\Psr17\ResourceStreamFactory`. That class delegates `createStream()` and returns a `ResourceStream`, a PSR-7 stream over a PHP resource, from the other two. Both classes are `@internal` and are the only implementation code in the suite; `composer.json` requires `psr/http-message` `^1.1 || ^2.0` for them. That builder is also the one exception to the string-default pattern described below: it declares `StreamFactoryInterface $factory = new \Art4\Requests\Psr\HttpClient()`, which PHP evaluates only when the builder runs, so the package still does not have to be installed. `league/uri` and `phrity/net-uri` are offered by `UriFactories` alone: each ships a URI factory and none of the other five. `League\Uri\HttpFactory` exists from 6.4.0. `phrity/net-stream`, from the author of `phrity/net-uri`, is not offered: its stream factory rejects the mode `rb` in `createStreamFromFile()` and treats a resource opened with it as unreadable in `createStreamFromResource()`.

This package requires `psr-discovery/discovery` `^1.4`: `Discover` gained the uploaded-file and URI methods in 1.1.0, began returning the instance given to `use()` in 1.3.0 and gained the server request methods in 1.4.0.

`PsrDiscovery\` maps to `src/` here and in every other suite package, so these classes share one namespace with the core's. Everything is static and process-global.

Registry API (shown for `RequestFactories`):

- `candidates()` lazily builds the ordered `CandidatesCollection` of implementations that can be constructed with no configuration. Order is priority: the first installed match wins. Mock libraries come first on purpose (`ServerRequestFactories`, `UploadedFileFactories` and `UriFactories` have none, because `psr-mock/http-factory-implementation` ships only request, response and stream factories). `neos/http-factories` comes last on purpose, and in `UriFactories` only the two URI libraries follow it, so `Discover::httpUriFactory()` returns one of those only where nothing else matches: Flow 8 and 9 install it next to `guzzlehttp/psr7` 2, and an application there keeps the Guzzle factory it got before this candidate existed. On Flow 7, which installs `guzzlehttp/psr7` 1, it is the only match.
- `allCandidates()` is `candidates()` plus implementations that are recognised but need configuration to construct (their builder is `static fn (): null => null`). Only `ServerRequestFactories` adds one, `neos/http-factories`. `Discover` keeps the collection object it is first given, so `add()`, `prefer()` and `set()` rebuild that object in place through `refreshExtendedCandidates()`.
- `discover()`, `singleton()` and `discoveries()` delegate to `Discover::httpRequestFactory()`, `Discover::httpRequestFactory(singleton: true)` and `Discover::httpRequestFactories()` in the core, unless `use()` supplied an instance. The registry keeps no singleton of its own, so `RequestFactories::singleton()` and `Discover::httpRequestFactory(singleton: true)` return the same object.
- `add()`, `prefer()` and `set()` change the candidates collection and rebuild the `allCandidates()` list. They leave an instance set with `use()` in place.
- `use(?RequestFactoryInterface $instance)` pins an instance and `using()` returns it. `Discover::httpRequestFactory()` asks `using()` before it looks at any candidate, so the pinned instance is returned there too, with or without `singleton: true`. `use(null)` returns to discovery.

What the core does with this class, and what follows from it:

- `Discover` builds the name of the registry class, `Implementations\Psr17\RequestFactories` below its own namespace, and calls `using()`, `candidates()` and `allCandidates()` on it. The name is not a literal, so a build whose namespace a prefixing tool renamed still finds its registry. Renaming the class, its namespace or those methods makes discovery throw `SupportPackageNotFoundException` until `discovery` is changed and released too.
- A candidate matches when `Composer\InstalledVersions::satisfies()` accepts its package name and constraint. The implementation class itself is never checked, and builders name it as a string default (`string $class = '\Vendor\Client'`) so nothing needs it installed. The analysers cannot see a wrong class name or constructor argument in a builder. The `installed implementations` tests can, but only for packages in `require-dev`; for anything else, check the upstream source at the lowest and the highest version of the range.
- `CandidatesCollection` is keyed by package name. Adding a second entry for the same package replaces the first, so two version ranges of one package cannot map to different classes.
- `Discover` remembers the matched candidate per interface until the candidate list changes. A `prefer()`, `add()` or `set()` made after a discovery takes effect on the next `Discover::httpRequestFactory()` call and replaces its singleton.
- `Discover` also keeps the collection object it first received. A test that resets only the registry's private statics changes what `RequestFactories::candidates()` returns but not what `Discover` iterates, and tests run in random order. That is why `beforeEach` here resets `Discover`'s statics too.
- The sibling `http-client-implementations` package calls `Discover::httpResponseFactory()`, `httpStreamFactory()`, `httpRequestFactory()` and `httpUriFactory()` from inside its client builders, so these registries are a runtime dependency of PSR-18 discovery.

## Changing the candidate list

This is what nearly every change to this repo is.

1. Add or edit a `CandidateEntity::create(package:, version:, builder:)` call in `candidates()` (constructible with no configuration) or `refreshExtendedCandidates()` (needs configuration, builder returns null; these are what `allCandidates()` adds to `candidates()`). Position sets priority. Constraints are written `'^5.0 | ^6.0 | ^7.0'`.
2. Builders follow `static fn (string $class = '\Vendor\Class'): object => new $class()`, passing constructor dependencies as named arguments when needed.
3. Update the "Implementations" lists in `README.md` and add a `CHANGELOG.md` entry.
4. Update the expected package lists in the "priority order" and `allCandidates()` tests. If the package can be installed next to the others, also add it to `require-dev` with the same range (written with `||`, as `composer-normalize` wants) and to the `installed implementations` dataset.
5. Repeat the edit in all six registry files, using that package's request, response, server request, stream, uploaded-file and URI factory class in each. A range may differ per registry: `RequestFactories` offers `typo3/cms-core` only at `^11.0`, because from 12 TYPO3's `RequestFactory` needs a constructor argument.

## Conventions

Enforced by php-cs-fixer (`src/` and `tests/`) and rector (`src/`), so run `composer phpcs:fix` instead of formatting by hand: `declare(strict_types=1)`, `final` classes, Yoda comparisons, `! $x` spacing, static closures, trailing commas in multiline lists, and class members sorted alphabetically within their visibility group (a new method goes in alphabetical position, not at the end). Static closures are not enforced in `tests/`, where Pest binds each test closure to the test case. Psalm reports a method that overrides or implements another without `#[Override]`.

Commit subjects in the history use `feat:`, `fix:`, `chore:`, `docs:`, `change:` and `release: X.Y.Z`. `CHANGELOG.md` follows Keep a Changelog and credits the contributor and PR. Releases are tagged `X.Y.Z` on `1.x`.
