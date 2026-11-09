<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use Illuminate\Support\LazyCollection;
use WiserWebSolutions\Lobbyist\Data\CommitteeMeeting;

interface CommitteeMeetingStreamProvider extends CommitteeScheduleProvider
{
    /** @return LazyCollection<int, CommitteeMeeting> */
    public function eachCommitteeMeeting(): LazyCollection;
}
