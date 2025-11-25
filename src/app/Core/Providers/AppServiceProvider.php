<?php

namespace App\Core\Providers;

use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use App\Repositories\InMemoryCarRepository;
use App\Repositories\InMemoryGroupRepository;
use App\Repositories\InMemoryJourneyRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CarRepositoryInterface::class, InMemoryCarRepository::class);
        $this->app->singleton(GroupRepositoryInterface::class, InMemoryGroupRepository::class);
        $this->app->singleton(JourneyRepositoryInterface::class, InMemoryJourneyRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
