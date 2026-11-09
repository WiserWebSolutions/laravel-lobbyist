<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use Carbon\CarbonInterface;
use WiserWebSolutions\Lobbyist\Data\Vote;

/** Resolves a roll call while preserving a caller's known bill and vote date. */
interface ContextualVoteLookup
{
    public function voteForBill(string $identifier, ?string $billId = null, ?CarbonInterface $votedOn = null): Vote;
}
