<?php

declare(strict_types=1);

namespace PsrDiscovery\Adapters\Psr17;

use InvalidArgumentException;
use Override;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Throwable;

use function in_array;
use function is_resource;
use function sprintf;

/**
 * @internal
 */
final class ResourceStream implements StreamInterface
{
    private mixed $resource;

    public function __construct(mixed $resource)
    {
        if (! is_resource($resource) || ! in_array(get_resource_type($resource), ['stream', 'persistent stream'], true)) {
            throw new InvalidArgumentException(sprintf('Expected a stream resource, %s given.', get_debug_type($resource)));
        }

        $this->resource = $resource;
    }

    #[Override]
    public function __toString(): string
    {
        try {
            if ($this->isSeekable()) {
                $this->rewind();
            }

            return $this->getContents();
        } catch (Throwable) {
            return '';
        }
    }

    #[Override]
    public function close(): void
    {
        if (is_resource($this->resource)) {
            fclose($this->resource);
        }

        $this->resource = null;
    }

    #[Override]
    public function detach(): mixed
    {
        try {
            return is_resource($this->resource) ? $this->resource : null;
        } finally {
            $this->resource = null;
        }
    }

    #[Override]
    public function eof(): bool
    {
        return ! is_resource($this->resource) || feof($this->resource);
    }

    #[Override]
    public function getContents(): string
    {
        if (! $this->isReadable() || ! is_resource($this->resource)) {
            throw new RuntimeException('The stream is not readable.');
        }

        return $this->data(stream_get_contents($this->resource), 'read');
    }

    #[Override]
    public function getMetadata(?string $key = null): mixed
    {
        $metadata = is_resource($this->resource) ? stream_get_meta_data($this->resource) : [];

        return null === $key ? $metadata : ($metadata[$key] ?? null);
    }

    #[Override]
    public function getSize(): ?int
    {
        $stats = is_resource($this->resource) ? fstat($this->resource) : false;

        return false === $stats ? null : $stats['size'];
    }

    #[Override]
    public function isReadable(): bool
    {
        return 1 === preg_match('/[r+]/', $this->mode());
    }

    #[Override]
    public function isSeekable(): bool
    {
        return is_resource($this->resource) && stream_get_meta_data($this->resource)['seekable'];
    }

    #[Override]
    public function isWritable(): bool
    {
        return 1 === preg_match('/[waxc+]/', $this->mode());
    }

    #[Override]
    public function read(int $length): string
    {
        if (! $this->isReadable() || ! is_resource($this->resource)) {
            throw new RuntimeException('The stream is not readable.');
        }

        if (0 > $length) {
            throw new RuntimeException('The length to read cannot be negative.');
        }

        return 0 === $length ? '' : $this->data(fread($this->resource, $length), 'read from');
    }

    #[Override]
    public function rewind(): void
    {
        $this->seek(0);
    }

    #[Override]
    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        if (! $this->isSeekable() || ! is_resource($this->resource)) {
            throw new RuntimeException('The stream is not seekable.');
        }

        if (-1 === fseek($this->resource, $offset, $whence)) {
            throw new RuntimeException(sprintf('The stream cannot seek to offset %d.', $offset));
        }
    }

    #[Override]
    public function tell(): int
    {
        if (! is_resource($this->resource)) {
            throw new RuntimeException('The stream is detached or closed.');
        }

        return $this->bytes(ftell($this->resource), 'tell the position of');
    }

    #[Override]
    public function write(string $string): int
    {
        if (! $this->isWritable() || ! is_resource($this->resource)) {
            throw new RuntimeException('The stream is not writable.');
        }

        return $this->bytes(fwrite($this->resource, $string), 'write to');
    }

    private function bytes(false | int $result, string $operation): int
    {
        if (false === $result) {
            throw new RuntimeException(sprintf('Unable to %s the stream.', $operation));
        }

        return $result;
    }

    private function data(false | string $result, string $operation): string
    {
        if (false === $result) {
            throw new RuntimeException(sprintf('Unable to %s the stream.', $operation));
        }

        return $result;
    }

    private function mode(): string
    {
        return is_resource($this->resource) ? stream_get_meta_data($this->resource)['mode'] : '';
    }
}
