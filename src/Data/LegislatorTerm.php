<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Spatie\LaravelData\Data;

/** Source precision is retained: year-only dates never become invented exact dates. */
final class LegislatorTerm extends Data
{
    public function __construct(
        public string $chamber,
        public ?string $representedState = null,
        public ?string $district = null,
        public ?string $party = null,
        public ?int $sessionId = null,
        public ?int $startYear = null,
        public ?int $endYear = null,
        public ?string $startedOn = null,
        public ?string $endedOn = null,
    ) {}
}
