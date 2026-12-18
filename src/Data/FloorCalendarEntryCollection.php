<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Illuminate\Support\Collection;
use WiserWebSolutions\Lobbyist\Enums\Chamber;

/** @extends Collection<int, FloorCalendarEntry> */
class FloorCalendarEntryCollection extends Collection
{
    public function byChamber(Chamber $chamber): static
    {
        return $this->filter(fn (FloorCalendarEntry $entry): bool => $entry->chamber === $chamber)->values();
    }
}
