<?php

namespace WiserWebSolutions\Lobbyist\Facades;

use Illuminate\Support\Facades\Facade;
use WiserWebSolutions\Lobbyist\LobbyistManager;

/**
 * @method static \WiserWebSolutions\Lobbyist\Contracts\LobbyistDriver state(string $state, ?string $provider = null)
 * @method static \WiserWebSolutions\Lobbyist\Contracts\LobbyistDriver driver(string|null $driver = null)
 * @method static \WiserWebSolutions\Lobbyist\LobbyistManager extend(string $driver, \Closure $callback)
 * @method static \WiserWebSolutions\Lobbyist\Contracts\LobbyistDriver jurisdiction(string $jurisdiction, ?string $provider = null)
 * @method static \WiserWebSolutions\Lobbyist\Contracts\LobbyistDriver provider(string $provider, ?string $jurisdiction = null)
 * @method static string providerFor(string $jurisdiction)
 * @method static string getDefaultDriver()
 *
 * @see LobbyistManager
 */
class Lobbyist extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'lobbyist';
    }
}
