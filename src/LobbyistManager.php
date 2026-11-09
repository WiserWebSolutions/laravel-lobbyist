<?php

namespace WiserWebSolutions\Lobbyist;

use Closure;
use Illuminate\Support\Manager;
use InvalidArgumentException;
use WiserWebSolutions\Lobbyist\Contracts\LobbyistDriver;
use WiserWebSolutions\Lobbyist\Exceptions\LobbyistException;

/** Resolves named providers and explicitly configured jurisdiction preferences. */
class LobbyistManager extends Manager
{
    /** @var array<string, string> */
    protected array $aliases = [];

    public function getDefaultDriver(): string
    {
        return $this->config->get('lobbyist.drivers.default') ?? 'legiscan';
    }

    /**
     * Return an independent context; the manager only caches unscoped prototypes.
     *
     * @param  string|null  $driver
     */
    public function driver($driver = null): LobbyistDriver
    {
        $name = $driver ?? $this->getDefaultDriver();
        $seen = [];
        while (! isset($this->customCreators[$name]) && isset($this->aliases[$name])) {
            if (isset($seen[$name])) {
                throw new InvalidArgumentException('Circular Lobbyist provider alias.');
            }
            $seen[$name] = true;
            $name = $this->aliases[$name];
        }
        $instance = parent::driver($name);
        if (! $instance instanceof LobbyistDriver) {
            throw new LobbyistException("Lobbyist provider [{$name}] must implement the shared driver contract.");
        }

        return clone $instance;
    }

    public function provider(string $provider, ?string $jurisdiction = null): LobbyistDriver
    {
        $driver = $this->driver($provider);

        return $jurisdiction === null ? $driver : $this->scope($driver, $jurisdiction);
    }

    public function jurisdiction(string $jurisdiction, ?string $provider = null): LobbyistDriver
    {
        $name = $provider ?? $this->providerFor($jurisdiction);
        if (! $this->registered($name)) {
            throw new LobbyistException(
                "No Lobbyist driver [{$name}] is registered. Install its provider package or register one via Lobbyist::extend()."
            );
        }

        return $this->provider($name, $jurisdiction);
    }

    /** Backwards-compatible name for jurisdiction(). */
    public function state(string $state, ?string $provider = null): LobbyistDriver
    {
        return $this->jurisdiction($state, $provider);
    }

    public function providerFor(string $jurisdiction): string
    {
        $jurisdiction = strtoupper(trim($jurisdiction));
        $preferences = $this->config->get('lobbyist.jurisdictions', []);
        if (isset($preferences[$jurisdiction])) {
            return $preferences[$jurisdiction];
        }
        $legacy = strtolower($jurisdiction);

        return $this->registered($legacy) ? $legacy : $this->getDefaultDriver();
    }

    public function alias(string $alias, string $provider): static
    {
        $this->aliases[$alias] = $provider;

        return $this;
    }

    public function registered(string $provider): bool
    {
        return isset($this->customCreators[$provider]) || isset($this->aliases[$provider]);
    }

    public function extend($driver, Closure $callback): static
    {
        unset($this->drivers[$driver]);
        parent::extend($driver, $callback);

        return $this;
    }

    private function scope(LobbyistDriver $driver, string $jurisdiction): LobbyistDriver
    {
        $jurisdiction = strtoupper(trim($jurisdiction));
        if (! $driver->supportsJurisdiction($jurisdiction)) {
            throw new LobbyistException("Provider [{$driver->providerName()}] does not support jurisdiction [{$jurisdiction}].");
        }

        return $driver->setStateContext($jurisdiction);
    }
}
