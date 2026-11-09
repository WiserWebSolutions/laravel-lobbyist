<?php

namespace WiserWebSolutions\Lobbyist\Tests;

use WiserWebSolutions\Lobbyist\Exceptions\LobbyistException;
use WiserWebSolutions\Lobbyist\Facades\Lobbyist;
use WiserWebSolutions\Lobbyist\LobbyistManager;
use WiserWebSolutions\Lobbyist\Tests\Fakes\FakeFullDriver;
use WiserWebSolutions\Lobbyist\Tests\Fakes\FakeListOnlyDriver;

class LobbyistManagerTest extends TestCase
{
    private function manager(): LobbyistManager
    {
        return $this->app->make('lobbyist');
    }

    public function test_state_resolves_a_registered_state_driver(): void
    {
        $this->manager()->extend('pa', fn () => new FakeListOnlyDriver);

        $driver = Lobbyist::state('PA');

        $this->assertInstanceOf(FakeListOnlyDriver::class, $driver);
    }

    public function test_state_falls_back_to_the_default_driver_when_unregistered(): void
    {
        $this->manager()->extend('legiscan', fn () => new FakeFullDriver);

        $driver = Lobbyist::state('TX');

        $this->assertInstanceOf(FakeFullDriver::class, $driver);
    }

    public function test_state_context_receives_the_original_state_string(): void
    {
        $this->manager()->extend('legiscan', fn () => new FakeFullDriver);

        $driver = Lobbyist::state('tx');

        // AbstractDriver normalizes to upper-case.
        $this->assertSame('TX', $driver->stateContext());
    }

    public function test_missing_default_driver_throws_a_helpful_exception(): void
    {
        $this->expectException(LobbyistException::class);
        $this->expectExceptionMessageMatches('/No Lobbyist driver \[legiscan\] is registered/');

        Lobbyist::state('TX');
    }

    public function test_default_driver_name_comes_from_config(): void
    {
        config()->set('lobbyist.drivers.default', 'legiscan');

        $this->assertSame('legiscan', $this->manager()->getDefaultDriver());
    }

    public function test_explicit_jurisdiction_preference_takes_precedence_over_legacy_alias(): void
    {
        config()->set('lobbyist.jurisdictions', ['PA' => 'alternate.example']);
        $this->manager()->extend('pa', fn () => new FakeListOnlyDriver);
        $this->manager()->extend('alternate.example', fn () => new FakeFullDriver);

        $this->assertInstanceOf(FakeFullDriver::class, Lobbyist::state('pa'));
        $this->assertInstanceOf(FakeListOnlyDriver::class, Lobbyist::provider('pa', 'PA'));
    }

    public function test_provider_can_be_selected_without_changing_a_jurisdictions_preference(): void
    {
        config()->set('lobbyist.jurisdictions', ['PA' => 'preferred.example']);
        $this->manager()->extend('preferred.example', fn () => new FakeListOnlyDriver);
        $this->manager()->extend('alternate.example', fn () => new FakeFullDriver);

        $this->assertInstanceOf(FakeFullDriver::class, Lobbyist::jurisdiction('PA', 'alternate.example'));
        $this->assertInstanceOf(FakeListOnlyDriver::class, Lobbyist::jurisdiction('PA'));
    }

    public function test_the_same_provider_keeps_independent_contexts_for_multiple_jurisdictions(): void
    {
        $this->manager()->extend('national.example', fn () => new FakeFullDriver);
        config()->set('lobbyist.jurisdictions', ['PA' => 'national.example', 'TX' => 'national.example']);

        $pa = Lobbyist::state('PA');
        $tx = Lobbyist::state('TX');
        $named = Lobbyist::driver('national.example')->setStateContext('CA');

        $this->assertSame('PA', $pa->stateContext());
        $this->assertSame('TX', $tx->stateContext());
        $this->assertSame('CA', $named->stateContext());
        $this->assertNull(Lobbyist::driver('national.example')->stateContext());
    }

    public function test_missing_explicit_provider_does_not_silently_fall_back(): void
    {
        config()->set('lobbyist.jurisdictions', ['PA' => 'missing.example']);
        $this->manager()->extend('legiscan', fn () => new FakeFullDriver);
        $this->expectException(LobbyistException::class);
        $this->expectExceptionMessage('missing.example');

        Lobbyist::state('PA');
    }

    public function test_provider_construction_errors_are_not_treated_as_missing_registration(): void
    {
        $this->manager()->extend('pa', fn () => throw new \InvalidArgumentException('Invalid provider credentials.'));
        $this->manager()->extend('legiscan', fn () => new FakeFullDriver);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid provider credentials.');

        Lobbyist::state('PA');
    }

    public function test_a_provider_rejects_a_jurisdiction_outside_its_declared_coverage(): void
    {
        $this->manager()->extend('pa.example', fn () => new class extends FakeListOnlyDriver
        {
            public function jurisdictions(): array
            {
                return ['PA'];
            }
        });
        $this->expectException(LobbyistException::class);
        $this->expectExceptionMessage('does not support jurisdiction [TX]');

        Lobbyist::provider('pa.example', 'TX');
    }

    public function test_legacy_alias_can_be_overridden_without_replacing_the_canonical_provider(): void
    {
        $this->manager()->extend('palegis.us', fn () => new FakeFullDriver);
        $this->manager()->alias('pa', 'palegis.us');
        $this->assertInstanceOf(FakeFullDriver::class, Lobbyist::driver('pa'));

        $this->manager()->extend('pa', fn () => new FakeListOnlyDriver);

        $this->assertInstanceOf(FakeListOnlyDriver::class, Lobbyist::state('PA'));
        $this->assertInstanceOf(FakeFullDriver::class, Lobbyist::driver('palegis.us'));
    }

    public function test_reregistering_a_provider_replaces_the_resolved_prototype(): void
    {
        $this->manager()->extend('example', fn () => new FakeFullDriver);
        $this->assertInstanceOf(FakeFullDriver::class, Lobbyist::driver('example'));

        $this->manager()->extend('example', fn () => new FakeListOnlyDriver);

        $this->assertInstanceOf(FakeListOnlyDriver::class, Lobbyist::driver('example'));
    }
}
