<?php

namespace App\Services\Music;

use RuntimeException;

class ProviderUnavailable extends RuntimeException
{
    public function __construct(public readonly string $provider, string $reason, ?\Throwable $previous = null)
    {
        parent::__construct("{$provider}: {$reason}", 0, $previous);
    }
}
