<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

use WiserWebSolutions\Lobbyist\Data\CommitteeCollection;

interface CommitteeProvider
{
    public function committees(): CommitteeCollection;
}
