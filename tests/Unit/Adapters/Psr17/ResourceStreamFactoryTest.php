<?php

declare(strict_types=1);

use Art4\Requests\Psr\{HttpClient, StringBasedStream};
use PsrDiscovery\Adapters\Psr17\{ResourceStream, ResourceStreamFactory};

beforeEach(function (): void {
    $this->file = tempnam(sys_get_temp_dir(), 'psr17');
    file_put_contents($this->file, 'content');
    $this->factory = new ResourceStreamFactory(new HttpClient());
});

afterEach(function (): void {
    unlink($this->file);
});

it('creates streams from strings with the factory it wraps', function (): void {
    $stream = $this->factory->createStream('content');

    expect($stream)->toBeInstanceOf(StringBasedStream::class)
        ->and((string) $stream)->toBe('content');
});

it('opens a file for reading by default', function (): void {
    $stream = $this->factory->createStreamFromFile($this->file);

    expect($stream)->toBeInstanceOf(ResourceStream::class)
        ->and((string) $stream)->toBe('content')
        ->and($stream->isWritable())->toBeFalse();
});

it('opens a file in the mode asked for', function (): void {
    $this->factory->createStreamFromFile($this->file, 'w+')->write('replaced');

    expect(file_get_contents($this->file))->toBe('replaced');
});

it('rejects a mode fopen() does not know', function (string $mode): void {
    $this->factory->createStreamFromFile($this->file, $mode);
})->with([
    'an empty mode' => [''],
    'an unknown letter' => ['z'],
    'an unknown flag' => ['rz'],
    'a flag first' => ['+r'],
])->throws(InvalidArgumentException::class, 'is invalid');

it('throws when the file cannot be opened', function (string $filename): void {
    $this->factory->createStreamFromFile($filename);
})->with([
    'a file that does not exist' => [sys_get_temp_dir() . '/psr17-missing/file'],
    'an empty name' => [''],
])->throws(RuntimeException::class, 'cannot be opened');

it('wraps a resource without reopening it', function (): void {
    $resource = fopen($this->file, 'rb');
    $stream = $this->factory->createStreamFromResource($resource);

    expect($stream)->toBeInstanceOf(ResourceStream::class)
        ->and($stream->detach())->toBe($resource);
});

it('rejects a value that is not a resource', function (): void {
    $this->factory->createStreamFromResource('content');
})->throws(InvalidArgumentException::class);
