<?php

namespace WiserWebSolutions\Lobbyist\Events;

/** Emitted before actual requests, including retries, without credentials. */
final readonly class SourceRequestStarting
{
    public function __construct(public string $source, public string $operation) {}
}
