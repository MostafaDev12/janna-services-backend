<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // The website and the admin dashboard are built on Bootstrap 5 (no Tailwind).
        // Laravel's default paginator view is the Tailwind one, whose utility classes
        // (w-5 h-5 on the arrow SVGs, sm:hidden / hidden sm:flex on the mobile and
        // desktop variants) have no CSS here: the arrows render at full width and both
        // variants show. Use Bootstrap 5 markup everywhere, with Janna's own view for
        // length-aware paginators (translated labels, RTL-aware arrows, compact layout).
        Paginator::useBootstrapFive();
        Paginator::defaultView('pagination.janna');
    }
}
