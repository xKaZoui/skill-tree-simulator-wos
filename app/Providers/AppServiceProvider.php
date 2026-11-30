<?php

namespace App\Providers;

use App\Models\WarPlayer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // the player search gets every player's name
        View::composer('war.partials.search', fn ($view) => $view->with('searchList', WarPlayer::searchList()));
    }
}
