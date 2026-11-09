<?php

namespace WiserWebSolutions\Lobbyist\Exceptions;

use RuntimeException;

class SourceRateLimited extends RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct('Source requests are rate limited; resume after '.$retryAfter.' seconds.');
    }
}
