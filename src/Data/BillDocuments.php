<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Spatie\LaravelData\Data;
use WiserWebSolutions\Lobbyist\Enums\BillDocumentType;
use WiserWebSolutions\Lobbyist\Enums\DocumentAvailability;

/** A result with explicit coverage: missing source coverage is not an empty search. */
final class BillDocuments extends Data
{
    /** @param array<string, string> $coverage */
    public function __construct(
        public BillDocumentCollection $documents,
        public array $coverage = [],
        public ?string $note = null,
    ) {}

    public function availability(BillDocumentType $type): DocumentAvailability
    {
        if ($this->documents->ofType($type)->isNotEmpty()) {
            return DocumentAvailability::Available;
        }

        return DocumentAvailability::tryFrom($this->coverage[$type->value] ?? '') ?? DocumentAvailability::NotProvided;
    }

    public function memos(): BillDocumentCollection
    {
        return $this->documents->memos();
    }

    /** @param list<BillDocumentType> $coveredTypes */
    public static function forBill(Bill $bill, array $coveredTypes = [], ?string $note = null): self
    {
        $coverage = [];
        foreach ($coveredTypes as $type) {
            $coverage[$type->value] = ($bill->meta['shallow'] ?? false)
                ? DocumentAvailability::NotLoaded->value : DocumentAvailability::NonePublished->value;
        }

        return new self($bill->documents(), $coverage, $note);
    }
}
