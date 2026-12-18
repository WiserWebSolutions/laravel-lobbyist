<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Spatie\LaravelData\Data;
use WiserWebSolutions\Lobbyist\Enums\Chamber;

/** The considering chamber may differ from the one that introduced the bill. */
final class FloorCalendarEntry extends Data
{
    public function __construct(
        public Chamber $chamber,
        public string $designator,
        public string $calendar,
        public string|int|null $billId = null,
        public ?string $category = null,
        public ?string $title = null,
        public ?string $url = null,
    ) {}
}
