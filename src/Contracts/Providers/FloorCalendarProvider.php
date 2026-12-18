<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use WiserWebSolutions\Lobbyist\Data\FloorCalendarEntryCollection;

/** A complete current listing of measures awaiting possible floor action. */
interface FloorCalendarProvider
{
    /** Return an empty collection for an empty calendar. Throw if the snapshot is unavailable. */
    public function floorCalendarEntries(): FloorCalendarEntryCollection;
}
