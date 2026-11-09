<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use WiserWebSolutions\Lobbyist\Data\CommitteeAssignmentCollection;
use WiserWebSolutions\Lobbyist\Data\CommitteeCollection;

/** Matches a source's assignments against a caller-supplied committee directory. */
interface CommitteeAssignmentLookup
{
    public function committeeAssignmentsFor(CommitteeCollection $committees): CommitteeAssignmentCollection;
}
