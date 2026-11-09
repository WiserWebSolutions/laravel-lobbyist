<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Illuminate\Support\Collection;
use WiserWebSolutions\Lobbyist\Enums\BillDocumentType;

/** @extends Collection<int, BillDocument> */
class BillDocumentCollection extends Collection
{
    public function ofType(BillDocumentType $type): static
    {
        return $this->filter(fn (BillDocument $document): bool => $document->type === $type)->values();
    }

    public function memos(): static
    {
        return $this->filter(fn (BillDocument $document): bool => $document->type->isMemo())->values();
    }
}
