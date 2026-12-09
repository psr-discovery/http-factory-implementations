<?php

declare(strict_types=1);

use PsrDiscovery\Adapters\Psr17\ResourceStream;
use PsrDiscovery\Tests\Fixtures\BrokenStream;

beforeEach(function (): void {
    $this->file = tempnam(sys_get_temp_dir(), 'psr17');
    file_put_contents($this->file, 'content');
});

afterEach(function (): void {
    unlink($this->file);
});

it('writes to the resource and reports the position and size', function (): void {
    $stream = new ResourceStream(fopen('php://temp', 'w+b'));

    expect($stream->write('hello'))->toBe(5)
        ->and($stream->tell())->toBe(5)
        ->and($stream->getSize())->toBe(5);
});

it('reads from the current position up to the length asked for', function (): void {
    $stream = new ResourceStream(fopen($this->file, 'rb'));

    expect($stream->read(3))->toBe('con')
        ->and($stream->eof())->toBeFalse()
        ->and($stream->getContents())->toBe('tent')
        ->and($stream->read(1))->toBe('')
        ->and($stream->eof())->toBeTrue();
});

it('returns an empty string for a zero-length read', function (): void {
    $stream = new ResourceStream(fopen($this->file, 'rb'));

    expect($stream->read(0))->toBe('')
        ->and($stream->tell())->toBe(0);
});

it('rejects a negative read length', function (): void {
    (new ResourceStream(fopen($this->file, 'rb')))->read(-1);
})->throws(RuntimeException::class, 'negative');

it('casts to the whole content whatever the position', function (): void {
    $stream = new ResourceStream(fopen($this->file, 'rb'));
    $stream->read(3);

    expect((string) $stream)->toBe('content');
});

it('moves to the position sought', function (): void {
    $stream = new ResourceStream(fopen($this->file, 'rb'));

    $stream->seek(3);
    expect($stream->tell())->toBe(3);

    $stream->seek(-2, SEEK_END);
    expect($stream->getContents())->toBe('nt');

    $stream->rewind();
    expect($stream->tell())->toBe(0);
});

it('throws when it cannot seek to the position', function (): void {
    (new ResourceStream(fopen($this->file, 'rb')))->seek(-1);
})->throws(RuntimeException::class, 'cannot seek');

it('reports what the mode of the resource allows', function (string $mode, bool $readable, bool $writable): void {
    $stream = new ResourceStream(fopen($this->file, $mode));

    expect($stream->isReadable())->toBe($readable)
        ->and($stream->isWritable())->toBe($writable)
        ->and($stream->isSeekable())->toBeTrue();
})->with([
    'r' => ['r', true, false],
    'r+' => ['r+', true, true],
    'w' => ['w', false, true],
    'w+' => ['w+', true, true],
    'a' => ['a', false, true],
    'a+' => ['a+', true, true],
    'c' => ['c', false, true],
    'c+' => ['c+', true, true],
]);

it('refuses to read a resource opened for writing only', function (string $method, array $arguments): void {
    (new ResourceStream(fopen($this->file, 'wb')))->{$method}(...$arguments);
})->with([
    'read()' => ['read', [1]],
    'getContents()' => ['getContents', []],
])->throws(RuntimeException::class, 'not readable');

it('refuses to write to a resource opened for reading only', function (): void {
    (new ResourceStream(fopen($this->file, 'rb')))->write('content');
})->throws(RuntimeException::class, 'not writable');

it('refuses to seek a resource that cannot seek', function (): void {
    [$socket] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
    $stream = new ResourceStream($socket);

    expect($stream->isSeekable())->toBeFalse()
        ->and(fn () => $stream->rewind())->toThrow(RuntimeException::class, 'not seekable');
});

it('casts a resource that cannot seek to what is left to read', function (): void {
    [$reader, $writer] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
    fwrite($writer, 'content');
    fclose($writer);

    expect((string) new ResourceStream($reader))->toBe('content');
});

it('returns the metadata of the resource', function (): void {
    $stream = new ResourceStream(fopen($this->file, 'rb'));

    expect($stream->getMetadata())->toBeArray()->toHaveKey('uri', $this->file)
        ->and($stream->getMetadata('mode'))->toBe('rb')
        ->and($stream->getMetadata('unknown'))->toBeNull();
});

it('hands over the resource on detach and stops working', function (): void {
    $resource = fopen($this->file, 'r+b');
    $stream = new ResourceStream($resource);

    expect($stream->detach())->toBe($resource)
        ->and($stream->detach())->toBeNull()
        ->and(\is_resource($resource))->toBeTrue()
        ->and($stream->isReadable())->toBeFalse()
        ->and($stream->isWritable())->toBeFalse()
        ->and($stream->isSeekable())->toBeFalse()
        ->and($stream->eof())->toBeTrue()
        ->and($stream->getSize())->toBeNull()
        ->and($stream->getMetadata())->toBe([])
        ->and($stream->getMetadata('mode'))->toBeNull()
        ->and((string) $stream)->toBe('')
        ->and(fn () => $stream->tell())->toThrow(RuntimeException::class, 'detached or closed');
});

it('closes the resource', function (): void {
    $resource = fopen($this->file, 'rb');
    $stream = new ResourceStream($resource);

    $stream->close();
    $stream->close();

    expect(\is_resource($resource))->toBeFalse()
        ->and($stream->detach())->toBeNull();
});

it('stops working when the resource is closed elsewhere', function (): void {
    $resource = fopen($this->file, 'rb');
    $stream = new ResourceStream($resource);
    fclose($resource);

    expect($stream->eof())->toBeTrue()
        ->and($stream->getSize())->toBeNull()
        ->and($stream->isReadable())->toBeFalse()
        ->and((string) $stream)->toBe('')
        ->and(fn () => $stream->tell())->toThrow(RuntimeException::class, 'detached or closed');

    $stream->close();
});

it('rejects a value that is not a resource', function (mixed $value): void {
    new ResourceStream($value);
})->with([
    'a string' => ['php://temp'],
    'null' => [null],
    'an object' => [new stdClass()],
])->throws(InvalidArgumentException::class, 'Expected a stream resource');

it('rejects a resource that is not a stream', function (): void {
    new ResourceStream(stream_context_create());
})->throws(InvalidArgumentException::class, 'Expected a stream resource');

it('throws when the operation on the resource fails', function (): void {
    stream_wrapper_register('broken', BrokenStream::class);

    try {
        $stream = new ResourceStream(fopen('broken://stream', 'r+b'));

        expect(fn () => $stream->read(1))->toThrow(RuntimeException::class, 'Unable to read from the stream.')
            ->and(fn () => $stream->write('content'))->toThrow(RuntimeException::class, 'Unable to write to the stream.');
    } finally {
        stream_wrapper_unregister('broken');
    }
});
