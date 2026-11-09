<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use WiserWebSolutions\Lobbyist\Data\Bill;
use WiserWebSolutions\Lobbyist\Data\BillDocuments;

interface BillDocumentProvider
{
    /**
     * Retrieve memos and other supporting documents associated with a bill.
     * Accepting a Bill avoids a redundant bill lookup. Source failures throw;
     * the returned coverage describes missing data, never network failures.
     */
    public function billDocuments(Bill|int|string $bill): BillDocuments;
}
