<?php

namespace WiserWebSolutions\Lobbyist\Tests\Data;

use WiserWebSolutions\Lobbyist\Data\Bill;
use WiserWebSolutions\Lobbyist\Data\BillDocument;
use WiserWebSolutions\Lobbyist\Data\BillDocuments;
use WiserWebSolutions\Lobbyist\Data\Legislator;
use WiserWebSolutions\Lobbyist\Data\Vote;
use WiserWebSolutions\Lobbyist\Data\VoteCast;
use WiserWebSolutions\Lobbyist\Enums\BillDocumentType;
use WiserWebSolutions\Lobbyist\Enums\DocumentAvailability;
use WiserWebSolutions\Lobbyist\Enums\StateEnum;
use WiserWebSolutions\Lobbyist\Enums\VotePosition;
use WiserWebSolutions\Lobbyist\Tests\TestCase;

class BillDocumentsTest extends TestCase
{
    public function test_legacy_memo_fields_remain_accessible_as_documents(): void
    {
        $bill = new Bill(['id' => 42, 'state' => StateEnum::PA, 'memo' => 'School funding', 'memo_url' => 'https://example.gov/memo/42']);
        $result = BillDocuments::forBill($bill);
        $this->assertSame('School funding', $result->memos()->first()->title);
        $this->assertSame(DocumentAvailability::Available, $result->availability(BillDocumentType::CosponsorshipMemo));
        $this->assertSame(DocumentAvailability::NotProvided, $result->availability(BillDocumentType::DearColleagueLetter));
    }

    public function test_snapshots_restore_documents_and_nested_typed_children(): void
    {
        $bill = new Bill(['id' => 42, 'state' => StateEnum::PA,
            'documents' => [new BillDocument(['id' => 'test:memo:42', 'type' => BillDocumentType::SponsorMemo, 'body' => '<p>Support schools.</p>'])],
            'sponsors' => [new Legislator(['id' => 7, 'state' => StateEnum::PA])],
            'votes' => [new Vote(['id' => 9, 'positions' => [new VoteCast(['legislator_id' => 7, 'position' => VotePosition::Present])]])]]);
        $restored = Bill::fromSnapshot(json_decode(json_encode($bill->snapshot(), JSON_THROW_ON_ERROR), true));
        $this->assertSame(StateEnum::PA, $restored->sponsors()->first()->state);
        $this->assertSame(VotePosition::Present, $restored->votes()->first()->positions()->first()->position);
        $this->assertSame('Support schools.', $restored->memos()->first()->body);
    }

    public function test_an_unloaded_payload_is_distinct_from_an_empty_covered_source(): void
    {
        $covered = BillDocuments::forBill(new Bill([]), [BillDocumentType::SponsorMemo]);
        $unloaded = BillDocuments::forBill(new Bill(['shallow' => true]), [BillDocumentType::SponsorMemo]);
        $this->assertSame(DocumentAvailability::NonePublished, $covered->availability(BillDocumentType::SponsorMemo));
        $this->assertSame(DocumentAvailability::NotLoaded, $unloaded->availability(BillDocumentType::SponsorMemo));
    }
}
