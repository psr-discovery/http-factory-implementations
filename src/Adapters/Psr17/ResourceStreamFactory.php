<?php

declare(strict_types=1);

namespace PsrDiscovery\Adapters\Psr17;

use InvalidArgumentException;
use Override;
use Psr\Http\Message\{StreamFactoryInterface, StreamInterface};
use RuntimeException;
use ValueError;

use function sprintf;

/**
 * @internal
 */
final readonly class ResourceStreamFactory implements StreamFactoryInterface
{
    public function __construct(
        private StreamFactoryInterface $factory,
    ) {
    }

    #[Override]
    public function createStream(string $content = ''): StreamInterface
    {
        return $this->factory->createStream($content);
    }

    #[Override]
    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        if (1 !== preg_match('/^[rwaxc][+bten]*$/', $mode)) {
            throw new InvalidArgumentException(sprintf('The mode "%s" is invalid.', $mode));
        }

        set_error_handler(static fn (): bool => true);

        try {
            $resource = fopen($filename, $mode);
        } catch (ValueError) {
            $resource = false;
        } finally {
            restore_error_handler();
        }

        if (false === $resource) {
            throw new RuntimeException(sprintf('The file "%s" cannot be opened.', $filename));
        }

        return new ResourceStream($resource);
    }

    #[Override]
    public function createStreamFromResource(mixed $resource): StreamInterface
    {
        return new ResourceStream($resource);
    }
}
