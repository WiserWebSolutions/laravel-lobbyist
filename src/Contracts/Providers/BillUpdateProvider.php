<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use Carbon\CarbonInterface;
use Illuminate\Support\LazyCollection;
use WiserWebSolutions\Lobbyist\Data\Bill;

interface BillUpdateProvider
{
    /** @return LazyCollection<int, Bill> Shallow revisions; hydrate through BillLookup before replacing relationships. */
    public function updatedBills(int|string $sessionId, CarbonInterface $from, CarbonInterface $to): LazyCollection;
}
