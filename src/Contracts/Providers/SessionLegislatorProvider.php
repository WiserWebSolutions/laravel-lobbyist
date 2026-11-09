<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use WiserWebSolutions\Lobbyist\Data\LegislatorCollection;

interface SessionLegislatorProvider
{
    public function legislatorsForSession(int|string $sessionId): LegislatorCollection;
}
