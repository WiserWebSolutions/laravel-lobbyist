<?php

namespace WiserWebSolutions\Lobbyist\Support;

use Carbon\CarbonImmutable;
use RuntimeException;
use WiserWebSolutions\Lobbyist\Data\Session;
use WiserWebSolutions\Lobbyist\Enums\StateEnum;

/**
 * Legislative identity shared by official federal providers.
 *
 * The congress:* namespace identifies the legislature, not the supplying
 * provider. Retaining it preserves existing stored bills, members and votes.
 * Provider provenance belongs in source metadata and never changes these IDs.
 */
final class FederalIdentity
{
    public const TYPES = ['hr', 's', 'hres', 'sres', 'hjres', 'sjres', 'hconres', 'sconres'];

    public static function currentCongress(): int
    {
        $date = CarbonImmutable::now('America/New_York');
        $newCongressBegins = CarbonImmutable::create($date->year, 1, 3, 12, 0, 0, 'America/New_York');
        $year = $date->year - ($date->year % 2 === 1 && $date->lt($newCongressBegins) ? 1 : 0);

        return intdiv($year - 1789, 2) + 1;
    }

    public static function session(int $congress): Session
    {
        $start = 1789 + ($congress - 1) * 2;

        return new Session(['id' => $congress, 'state' => StateEnum::US, 'name' => $congress.'th Congress',
            'title' => $start.'-'.($start + 1), 'year_start' => $start, 'year_end' => $start + 1,
            'prior' => $congress < self::currentCongress(), 'sine_die' => $congress < self::currentCongress()]);
    }

    public static function billId(int $congress, string $type, int|string $number): string
    {
        $type = strtolower($type);
        if (! in_array($type, self::TYPES, true) || $congress < 1 || ! ctype_digit((string) $number) || (int) $number < 1) {
            throw new RuntimeException('Invalid congressional measure identity.');
        }

        return SourceIdentifier::qualify('congress', 'bill', $congress, $type, (int) $number);
    }

    public static function memberId(string $bioguide): string
    {
        if (! preg_match('/^[A-Z][0-9]{6}$/i', $bioguide)) {
            throw new RuntimeException('Invalid Bioguide identifier.');
        }

        return SourceIdentifier::qualify('congress', 'member', strtoupper($bioguide));
    }

    /** @return array{int, string, int} */
    public static function billParts(string $identifier): array
    {
        if (! preg_match('/^congress:bill:(\d+):([a-z]+):(\d+)$/i', $identifier, $match)) {
            throw new RuntimeException('Use a complete federal bill identifier including its Congress.');
        }
        self::billId((int) $match[1], $match[2], $match[3]);

        return [(int) $match[1], strtolower($match[2]), (int) $match[3]];
    }

    /** @return array{int, int, string, int} */
    public static function voteParts(string $identifier): array
    {
        if (! preg_match('/^congress:vote:([1-9]\d*):([12]):(house|senate):([1-9]\d*)$/', $identifier, $match)) {
            throw new RuntimeException('Invalid federal roll-call identifier.');
        }

        return [(int) $match[1], (int) $match[2], $match[3], (int) $match[4]];
    }
}
