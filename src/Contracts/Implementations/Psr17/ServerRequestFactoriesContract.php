<?php

declare(strict_types=1);

namespace PsrDiscovery\Contracts\Implementations\Psr17;

use Psr\Http\Message\ServerRequestFactoryInterface;

interface ServerRequestFactoriesContract extends FactoriesContract
{
    /**
     * Discover and instantiate a matching implementation.
     */
    public static function discover(): ?ServerRequestFactoryInterface;

    /**
     * Return a singleton instance of a matching implementation.
     */
    public static function singleton(): ?ServerRequestFactoryInterface;

    /**
     * Use a specific implementation instance.
     */
    public static function use(?ServerRequestFactoryInterface $instance): void;

    /**
     * Return the instance set with use(), or null when none is set.
     */
    public static function using(): ?ServerRequestFactoryInterface;
}
