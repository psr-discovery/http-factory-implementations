<?php

declare(strict_types=1);

namespace PsrDiscovery\Tests\Fixtures;

final class BrokenStream
{
    public mixed $context = null;

    public function stream_eof(): bool
    {
        return true;
    }

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_read(): false
    {
        return false;
    }

    public function stream_write(): false
    {
        return false;
    }
}
