<?php

namespace WiserWebSolutions\Lobbyist\Support;

use InvalidArgumentException;

final class SourceIdentifier
{
    public static function qualify(string $source, string $resource, int|string ...$parts): string
    {
        $segments = [$source, $resource, ...array_map(strval(...), $parts)];
        foreach ($segments as $segment) {
            if ($segment === '' || str_contains($segment, ':')) {
                throw new InvalidArgumentException('Identity segments must be nonempty and contain no colon.');
            }
        }

        return implode(':', $segments);
    }
}
