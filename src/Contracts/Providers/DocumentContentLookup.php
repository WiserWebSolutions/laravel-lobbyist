<?php

namespace WiserWebSolutions\Lobbyist\Contracts\Providers;

interface DocumentContentLookup
{
    public function documentContent(string $url): string;
}
