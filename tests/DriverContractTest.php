<?php

namespace WiserWebSolutions\Lobbyist\Tests;

use Carbon\CarbonImmutable;
use WiserWebSolutions\Lobbyist\Contracts\Capability;
use WiserWebSolutions\Lobbyist\Enums\Chamber;
use WiserWebSolutions\Lobbyist\Exceptions\UnsupportedOperationException;
use WiserWebSolutions\Lobbyist\Support\AbstractDriver;
use WiserWebSolutions\Lobbyist\Testing\AssertsDriverContract;
use WiserWebSolutions\Lobbyist\Tests\Fakes\FakeFullDriver;
use WiserWebSolutions\Lobbyist\Tests\Fakes\FakeListOnlyDriver;

class DriverContractTest extends TestCase
{
    use AssertsDriverContract;

    public function test_full_driver_advertises_every_capability(): void
    {
        $driver = new FakeFullDriver;

        $this->assertDriverContract($driver);
        $this->assertTrue($driver->supports(Capability::GetBill));
        $this->assertTrue($driver->supports(Capability::GetBillText));
        $this->assertTrue($driver->supports(Capability::ListBillTextHistory));
        $this->assertTrue($driver->supports(Capability::ListBillVotes));
        $this->assertTrue($driver->supports(Capability::ListBillChanges));
        $this->assertTrue($driver->supports(Capability::ListSponsoredBills));
        $this->assertTrue($driver->supports(Capability::ListCommitteeVotes));
        $this->assertTrue($driver->supports(Capability::ListFloorCalendarEntries));
        $this->assertSame(42, $driver->floorCalendarEntries()->byChamber(Chamber::House)->sole()->billId);
        $this->assertCount(0, $driver->floorCalendarEntries()->byChamber(Chamber::Senate));

        // "Full" is meant literally, so compare against the enum rather than a
        // hard-coded number: adding a Capability without teaching this fake to
        // satisfy it should fail here instead of quietly narrowing coverage.
        $this->assertCount(count(Capability::cases()), $driver->capabilities());
    }

    public function test_full_driver_splits_legislators_by_chamber(): void
    {
        $driver = new FakeFullDriver;

        $this->assertCount(11, $driver->legislators());
        $this->assertCount(5, $driver->representatives());
        $this->assertCount(6, $driver->senators());
    }

    public function test_list_only_driver_advertises_only_list_capabilities(): void
    {
        $driver = new FakeListOnlyDriver;

        $this->assertDriverContract($driver);

        $this->assertTrue($driver->supports(Capability::ListBills));
        $this->assertTrue($driver->supports(Capability::ListVotes));
        $this->assertFalse($driver->supports(Capability::GetBill));
        $this->assertFalse($driver->supports(Capability::ListLegislators));
    }

    public function test_unsupported_lookup_throws_rather_than_fatals(): void
    {
        $driver = new FakeListOnlyDriver;

        $this->assertUnsupportedLookupThrows($driver, 'bill');
        $this->assertUnsupportedLookupThrows($driver, 'vote');
        $this->assertUnsupportedLookupThrows($driver, 'representative');
        $this->assertUnsupportedLookupThrows($driver, 'billText');
        $this->assertUnsupportedLookupThrows($driver, 'billTextHistory');
    }

    public function test_unimplemented_shared_operations_throw_the_standard_exception(): void
    {
        $driver = new class extends AbstractDriver {};
        foreach (['sessions', 'bills', 'votes', 'legislators', 'senators', 'representatives',
            'committees', 'committeeAssignments', 'committeeMeetings', 'committeeVotes', 'chamberSessionDays', 'floorCalendarEntries'] as $method) {
            try {
                $driver->{$method}();
                $this->fail('Expected unsupported operation: '.$method);
            } catch (UnsupportedOperationException) {
                $this->assertTrue(true);
            }
        }
        $this->assertUnsupportedLookupThrows($driver, 'billTextVersion');
        $this->expectException(UnsupportedOperationException::class);
        $driver->updatedBills(119, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-06'));
    }
}
