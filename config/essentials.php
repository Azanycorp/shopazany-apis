<?php

declare(strict_types=1);
use NunoMaduro\Essentials\Configurables\AggressivePrefetching;
use NunoMaduro\Essentials\Configurables\AutomaticallyEagerLoadRelationships;
use NunoMaduro\Essentials\Configurables\FakeSleep;
use NunoMaduro\Essentials\Configurables\ForceScheme;
use NunoMaduro\Essentials\Configurables\ImmutableDates;
use NunoMaduro\Essentials\Configurables\PreventStrayRequests;
use NunoMaduro\Essentials\Configurables\ProhibitDestructiveCommands;
use NunoMaduro\Essentials\Configurables\SetDefaultPassword;
use NunoMaduro\Essentials\Configurables\ShouldBeStrict;
use NunoMaduro\Essentials\Configurables\Unguard;

return [

    /*
    |--------------------------------------------------------------------------
    | Aggressive Prefetching
    |--------------------------------------------------------------------------
    |
    | Improves front-end load times by enabling aggressive Vite prefetching.
    |
    */

    AggressivePrefetching::class => true,

    /*
    |--------------------------------------------------------------------------
    | Automatically Eager Load Relationships
    |--------------------------------------------------------------------------
    |
    | Automatically eager loads relationships defined in a model's $with
    | property to reduce N+1 queries. Also configured in AppServiceProvider.
    |
    */

    AutomaticallyEagerLoadRelationships::class => true,

    /*
    |--------------------------------------------------------------------------
    | Fake Sleep when running tests
    |--------------------------------------------------------------------------
    |
    */

    FakeSleep::class => true,

    /*
    |--------------------------------------------------------------------------
    | Force HTTPS scheme
    |--------------------------------------------------------------------------
    |
    | Enabled for production only, matching the existing URL configuration.
    |
    */

    ForceScheme::class => true,

    /*
    |--------------------------------------------------------------------------
    | Per-environment overrides
    |--------------------------------------------------------------------------
    |
    */

    'environments' => [
        ForceScheme::class => ['production'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Immutable Carbon Dates
    |--------------------------------------------------------------------------
    |
    | Disabled: the existing codebase relies on mutable Carbon instances and
    | Carbon type hints. Switching to CarbonImmutable is a behaviour change.
    |
    */

    ImmutableDates::class => false,

    /*
    |--------------------------------------------------------------------------
    | Prevent Stray Requests when running tests
    |--------------------------------------------------------------------------
    |
    */

    PreventStrayRequests::class => true,

    /*
    |--------------------------------------------------------------------------
    | Prohibit Destructive Commands
    |--------------------------------------------------------------------------
    |
    | Also configured in AppServiceProvider for production.
    |
    */

    ProhibitDestructiveCommands::class => true,

    /*
    |--------------------------------------------------------------------------
    | Set Default Password complexity
    |--------------------------------------------------------------------------
    |
    | Disabled: AppServiceProvider defines the application's Password default
    | rules. Letting Essentials override them would change registration rules.
    |
    */

    SetDefaultPassword::class => false,

    /*
    |--------------------------------------------------------------------------
    | Model should be strict
    |--------------------------------------------------------------------------
    |
    | Prevents lazy loading, silently discarding attributes and accessing
    | missing attributes.
    |
    */

    ShouldBeStrict::class => true,

    /*
    |--------------------------------------------------------------------------
    | Unguard models
    |--------------------------------------------------------------------------
    |
    | Disabled: models declare their mass-assignable attributes via the
    | #[Fillable] attribute, so mass assignment protection remains active.
    |
    */

    Unguard::class => false,

];
