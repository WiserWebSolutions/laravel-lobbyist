<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use WiserWebSolutions\Lobbyist\Data\Concerns\ParsesValues;
use WiserWebSolutions\Lobbyist\Enums\Chamber;

/**
 * A normalized vote / roll call, source-agnostic.
 *
 * Drivers map their raw payloads into the normalized `meta` shape below.
 * Recognized keys (all optional):
 *
 *   id           int|string
 *   bill_id      int|string|null
 *   chamber      Chamber|string|null
 *   date         string|CarbonInterface|null
 *   description  string
 *   yea, nay, nv, absent  int|null
 *   passed       bool|null
 *   url          string
 *   committee    string|null   set when this is a committee vote rather than a floor vote
 *   positions    VoteCastCollection|array<VoteCast>  see {@see positions()}
 */
final class Vote extends Data
{
    use ParsesValues;

    #[Computed]
    public int|string $id;

    #[Computed]
    public int|string|null $billId;

    #[Computed]
    public ?Chamber $chamber;

    #[Computed]
    public ?CarbonInterface $date;

    #[Computed]
    public string $description;

    #[Computed]
    public ?int $yea;

    #[Computed]
    public ?int $nay;

    #[Computed]
    public ?int $notVoting;

    #[Computed]
    public ?int $absent;

    #[Computed]
    public ?int $present;

    #[Computed]
    public ?bool $passed;

    #[Computed]
    public string $url;

    #[Computed]
    public ?string $committee;

    public function __construct(public array $meta)
    {
        $this->id = $this->meta['id'] ?? 0;
        $this->billId = $this->meta['bill_id'] ?? null;
        $this->chamber = ($this->meta['chamber'] ?? null) instanceof Chamber
            ? $this->meta['chamber']
            : Chamber::fromString($this->meta['chamber'] ?? null);
        $this->date = self::parseDate($this->meta['date'] ?? null);
        $this->description = self::parseString($this->meta['description'] ?? '');
        $this->yea = self::parseIntOrNull($this->meta['yea'] ?? null);
        $this->nay = self::parseIntOrNull($this->meta['nay'] ?? null);
        $this->notVoting = self::parseIntOrNull($this->meta['nv'] ?? null);
        $this->absent = self::parseIntOrNull($this->meta['absent'] ?? null);
        $this->present = self::parseIntOrNull($this->meta['present'] ?? null);
        $this->passed = isset($this->meta['passed']) ? (bool) $this->meta['passed'] : null;
        $this->url = self::parseString($this->meta['url'] ?? '');
        $committee = $this->meta['committee'] ?? null;
        $this->committee = is_string($committee) && trim($committee) !== '' ? trim($committee) : null;
    }

    /**
     * How each individual legislator voted on this roll call.
     *
     * The tally properties ({@see $yea}, {@see $nay}, ...) summarize the same
     * information, but only these casts let a member's voting record be
     * reconstructed. Sources that expose roll calls as a summary inside a bill
     * payload typically omit them, in which case a dedicated vote lookup is
     * required and this is empty until then.
     */
    public function positions(): VoteCastCollection
    {
        $positions = $this->meta['positions'] ?? [];

        return $positions instanceof VoteCastCollection
            ? $positions
            : new VoteCastCollection($positions);
    }
}
