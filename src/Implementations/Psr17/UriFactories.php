<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr17;

use Override;
use Psr\Http\Message\UriFactoryInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr17\UriFactoriesContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;

final class UriFactories extends Implementation implements UriFactoriesContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?UriFactoryInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        self::$candidates->add(CandidateEntity::create(
            package: 'guzzlehttp/psr7',
            version: '^2.0 | ^3.0',
            builder: static fn (string $class = '\GuzzleHttp\Psr7\HttpFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'nyholm/psr7',
            version: '^1.0',
            builder: static fn (string $class = '\Nyholm\Psr7\Factory\Psr17Factory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'http-interop/http-factory-guzzle',
            version: '^1.0',
            builder: static fn (string $class = '\Http\Factory\Guzzle\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'laminas/laminas-diactoros',
            version: '^2.0 | ^3.0',
            builder: static fn (string $class = '\Laminas\Diactoros\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'slim/psr7',
            version: '^1.0',
            builder: static fn (string $class = '\Slim\Psr7\Factory\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'typo3/cms-core',
            version: '^11.0 | ^12.0 | ^13.0 | ^14.0',
            builder: static fn (string $class = '\TYPO3\CMS\Core\Http\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'nimbly/capsule',
            version: '^2.0 | ^3.0',
            builder: static fn (string $class = '\Nimbly\Capsule\Factory\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'tuupola/http-factory',
            version: '^1.0.2',
            builder: static fn (string $class = '\Tuupola\Http\Factory\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'httpsoft/http-message',
            version: '^1.0.4',
            builder: static fn (string $class = '\HttpSoft\Message\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'neos/http-factories',
            version: '^7.0 | ^8.0 | ^9.0',
            builder: static fn (string $class = '\Neos\Http\Factories\UriFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'league/uri',
            version: '^6.4 | ^7.0',
            builder: static fn (string $class = '\League\Uri\HttpFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'phrity/net-uri',
            version: '^1.0 | ^2.0',
            builder: static fn (string $class = '\Phrity\Net\UriFactory'): object => new $class(),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?UriFactoryInterface
    {
        if (self::$using instanceof UriFactoryInterface) {
            return self::$using;
        }

        return Discover::httpUriFactory();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::httpUriFactories();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?UriFactoryInterface
    {
        if (self::$using instanceof UriFactoryInterface) {
            return self::$using;
        }

        return Discover::httpUriFactory(singleton: true);
    }

    #[Override]
    public static function use(?UriFactoryInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?UriFactoryInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());
    }
}
