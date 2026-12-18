<?php

namespace WiserWebSolutions\Lobbyist\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use WiserWebSolutions\Lobbyist\Contracts\Capability;
use WiserWebSolutions\Lobbyist\Contracts\DatasetArchive;
use WiserWebSolutions\Lobbyist\Contracts\LobbyistDriver;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillChangeProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillDocumentProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillTextHistoryLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillTextLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillTextVersionLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillUpdateProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\BillVoteProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\ChamberSessionScheduleProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\CommitteeAssignmentLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\CommitteeAssignmentProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\CommitteeMeetingStreamProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\CommitteeProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\CommitteeScheduleProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\CommitteeVoteProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\ContextualVoteLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\DatasetLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\DatasetProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\DocumentContentLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\FloorCalendarProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\LegislatorProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\RepresentativeLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\SessionLegislatorProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\SessionProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\SponsoredBillProvider;
use WiserWebSolutions\Lobbyist\Contracts\Providers\VoteLookup;
use WiserWebSolutions\Lobbyist\Contracts\Providers\VoteProvider;
use WiserWebSolutions\Lobbyist\Data\Bill;
use WiserWebSolutions\Lobbyist\Data\BillCollection;
use WiserWebSolutions\Lobbyist\Data\BillDocuments;
use WiserWebSolutions\Lobbyist\Data\BillText;
use WiserWebSolutions\Lobbyist\Data\BillTextCollection;
use WiserWebSolutions\Lobbyist\Data\ChamberCollection;
use WiserWebSolutions\Lobbyist\Data\ChamberSessionDayCollection;
use WiserWebSolutions\Lobbyist\Data\CommitteeAssignmentCollection;
use WiserWebSolutions\Lobbyist\Data\CommitteeCollection;
use WiserWebSolutions\Lobbyist\Data\CommitteeMeeting;
use WiserWebSolutions\Lobbyist\Data\CommitteeMeetingCollection;
use WiserWebSolutions\Lobbyist\Data\Dataset;
use WiserWebSolutions\Lobbyist\Data\DatasetCollection;
use WiserWebSolutions\Lobbyist\Data\FloorCalendarEntryCollection;
use WiserWebSolutions\Lobbyist\Data\Legislator;
use WiserWebSolutions\Lobbyist\Data\LegislatorCollection;
use WiserWebSolutions\Lobbyist\Data\Session;
use WiserWebSolutions\Lobbyist\Data\SessionCollection;
use WiserWebSolutions\Lobbyist\Data\Vote;
use WiserWebSolutions\Lobbyist\Data\VoteCollection;
use WiserWebSolutions\Lobbyist\Enums\Chamber;
use WiserWebSolutions\Lobbyist\Enums\StateEnum;
use WiserWebSolutions\Lobbyist\Exceptions\LobbyistException;
use WiserWebSolutions\Lobbyist\Exceptions\UnsupportedOperationException;

/**
 * Convenience base for drivers.
 *
 * Implements the shared state-context plumbing and derives {@see capabilities()}
 * from the provider/lookup interfaces the concrete driver actually implements,
 * so capability advertising can never drift from the type system. It also
 * supplies runtime safety-net implementations of the lookup methods that throw
 * {@see UnsupportedOperationException} unless the driver overrides them.
 */
abstract class AbstractDriver implements LobbyistDriver
{
    protected ?string $stateContext = null;

    protected string $provider = 'custom';

    public function providerName(): string
    {
        return $this->provider;
    }

    /**
     * Legacy drivers retain nationwide context support until they narrow it.
     *
     * @return list<string>
     */
    public function jurisdictions(): array
    {
        return array_map(fn (StateEnum $state): string => $state->abbr(), StateEnum::cases());
    }

    public function supportsJurisdiction(string $jurisdiction): bool
    {
        return in_array(strtoupper(trim($jurisdiction)), $this->jurisdictions(), true);
    }

    /**
     * The chambers this driver's state legislature has. Bicameral (House +
     * Senate) by default; override for a unicameral legislature.
     *
     * @var list<Chamber>
     */
    protected array $chambers = [Chamber::House, Chamber::Senate];

    /**
     * Maps each capability to the interface a driver must implement to claim it.
     *
     * @var array<string, class-string>
     */
    private const CAPABILITY_INTERFACES = [
        Capability::GetDocumentContent->value => DocumentContentLookup::class,
        Capability::GetCommitteeAssignments->value => CommitteeAssignmentLookup::class,
        Capability::GetContextualVote->value => ContextualVoteLookup::class,
        Capability::ListSessionLegislators->value => SessionLegislatorProvider::class,
        Capability::StreamCommitteeMeetings->value => CommitteeMeetingStreamProvider::class,
        Capability::GetBillDocuments->value => BillDocumentProvider::class,
        Capability::ListCommittees->value => CommitteeProvider::class,
        Capability::ListBillUpdates->value => BillUpdateProvider::class,
        Capability::ListSessions->value => SessionProvider::class,
        Capability::ListBills->value => BillProvider::class,
        Capability::GetBill->value => BillLookup::class,
        Capability::ListVotes->value => VoteProvider::class,
        Capability::GetVote->value => VoteLookup::class,
        Capability::ListLegislators->value => LegislatorProvider::class,
        Capability::GetRepresentative->value => RepresentativeLookup::class,
        Capability::GetBillText->value => BillTextLookup::class,
        Capability::ListBillTextHistory->value => BillTextHistoryLookup::class,
        Capability::GetBillTextVersion->value => BillTextVersionLookup::class,
        Capability::ListCommitteeAssignments->value => CommitteeAssignmentProvider::class,
        Capability::ListCommitteeMeetings->value => CommitteeScheduleProvider::class,
        Capability::ListChamberSessionDays->value => ChamberSessionScheduleProvider::class,
        Capability::ListFloorCalendarEntries->value => FloorCalendarProvider::class,
        Capability::ListBillVotes->value => BillVoteProvider::class,
        Capability::ListBillChanges->value => BillChangeProvider::class,
        Capability::ListSponsoredBills->value => SponsoredBillProvider::class,
        Capability::ListDatasets->value => DatasetProvider::class,
        Capability::GetDataset->value => DatasetLookup::class,
        Capability::ListCommitteeVotes->value => CommitteeVoteProvider::class,
    ];

    public function setStateContext(string $state): static
    {
        if (! $this->supportsJurisdiction($state)) {
            throw new LobbyistException("Provider [{$this->providerName()}] does not support jurisdiction [{$state}].");
        }
        $this->stateContext = (string) Str::of($state)->upper()->trim();

        return $this;
    }

    public function stateContext(): ?string
    {
        return $this->stateContext;
    }

    public function chambers(): ChamberCollection
    {
        return new ChamberCollection(
            array_map(fn (Chamber $chamber) => new ChamberContext($this, $chamber), $this->chambers)
        );
    }

    public function session(): Session
    {
        if (! $this instanceof SessionProvider) {
            throw UnsupportedOperationException::for($this, 'session');
        }

        $sessions = $this->sessions();
        $session = $sessions->active()->first() ?? $sessions->first();

        if ($session === null) {
            throw LobbyistException::driverError(
                "No sessions available for state [{$this->stateContext}]."
            );
        }

        return $session;
    }

    /**
     * @return list<Capability>
     */
    public function capabilities(): array
    {
        $capabilities = [];

        foreach (self::CAPABILITY_INTERFACES as $value => $interface) {
            if ($this instanceof $interface) {
                $capabilities[] = Capability::from($value);
            }
        }

        return $capabilities;
    }

    public function supports(Capability $capability): bool
    {
        $interface = self::CAPABILITY_INTERFACES[$capability->value];

        return $this instanceof $interface;
    }

    /** @return LazyCollection<int, CommitteeMeeting> */
    public function eachCommitteeMeeting(): LazyCollection
    {
        if (! $this instanceof CommitteeScheduleProvider) {
            throw UnsupportedOperationException::for($this, 'eachCommitteeMeeting');
        }

        return $this->committeeMeetings()->lazy();
    }

    public function sessions(): SessionCollection
    {
        throw UnsupportedOperationException::for($this, 'sessions');
    }

    public function bills(): BillCollection
    {
        throw UnsupportedOperationException::for($this, 'bills');
    }

    public function votes(): VoteCollection
    {
        throw UnsupportedOperationException::for($this, 'votes');
    }

    public function legislators(): LegislatorCollection
    {
        throw UnsupportedOperationException::for($this, 'legislators');
    }

    public function senators(): LegislatorCollection
    {
        throw UnsupportedOperationException::for($this, 'senators');
    }

    public function representatives(): LegislatorCollection
    {
        throw UnsupportedOperationException::for($this, 'representatives');
    }

    public function committees(): CommitteeCollection
    {
        throw UnsupportedOperationException::for($this, 'committees');
    }

    public function committeeAssignments(): CommitteeAssignmentCollection
    {
        throw UnsupportedOperationException::for($this, 'committeeAssignments');
    }

    public function committeeMeetings(): CommitteeMeetingCollection
    {
        throw UnsupportedOperationException::for($this, 'committeeMeetings');
    }

    public function committeeVotes(): VoteCollection
    {
        throw UnsupportedOperationException::for($this, 'committeeVotes');
    }

    public function chamberSessionDays(): ChamberSessionDayCollection
    {
        throw UnsupportedOperationException::for($this, 'chamberSessionDays');
    }

    public function floorCalendarEntries(): FloorCalendarEntryCollection
    {
        throw UnsupportedOperationException::for($this, 'floorCalendarEntries');
    }

    /** @return LazyCollection<int, Bill> */
    public function updatedBills(int|string $sessionId, CarbonInterface $from, CarbonInterface $to): LazyCollection
    {
        throw UnsupportedOperationException::for($this, 'updatedBills');
    }

    public function billTextVersion(string|int $textIdentifier): BillText
    {
        throw UnsupportedOperationException::for($this, 'billTextVersion');
    }

    public function documentContent(string $url): string
    {
        throw UnsupportedOperationException::for($this, 'documentContent');
    }

    public function committeeAssignmentsFor(CommitteeCollection $committees): CommitteeAssignmentCollection
    {
        throw UnsupportedOperationException::for($this, 'committeeAssignmentsFor');
    }

    public function bill(string|int $identifier): Bill
    {
        throw UnsupportedOperationException::for($this, 'bill');
    }

    public function legislatorsForSession(int|string $sessionId): LegislatorCollection
    {
        throw UnsupportedOperationException::for($this, 'legislatorsForSession');
    }

    public function voteForBill(string $identifier, ?string $billId = null, ?CarbonInterface $votedOn = null): Vote
    {
        throw UnsupportedOperationException::for($this, 'voteForBill');
    }

    public function vote(string|int $identifier): Vote
    {
        throw UnsupportedOperationException::for($this, 'vote');
    }

    public function billDocuments(Bill|int|string $bill): BillDocuments
    {
        if (! $bill instanceof Bill) {
            $bill = $this->bill($bill);
        }

        return BillDocuments::forBill($bill);
    }

    public function representative(string|int $identifier): Legislator
    {
        throw UnsupportedOperationException::for($this, 'representative');
    }

    public function billText(string|int $identifier): BillText
    {
        throw UnsupportedOperationException::for($this, 'billText');
    }

    public function billTextHistory(string|int $identifier): BillTextCollection
    {
        throw UnsupportedOperationException::for($this, 'billTextHistory');
    }

    public function votesForBill(string|int $identifier): VoteCollection
    {
        throw UnsupportedOperationException::for($this, 'votesForBill');
    }

    public function billChanges(): BillCollection
    {
        throw UnsupportedOperationException::for($this, 'billChanges');
    }

    public function sponsoredBills(string|int $personId): BillCollection
    {
        throw UnsupportedOperationException::for($this, 'sponsoredBills');
    }

    public function datasets(): DatasetCollection
    {
        throw UnsupportedOperationException::for($this, 'datasets');
    }

    public function dataset(Dataset|int|string $session): DatasetArchive
    {
        throw UnsupportedOperationException::for($this, 'dataset');
    }
}
