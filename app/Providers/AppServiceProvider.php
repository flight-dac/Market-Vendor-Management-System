<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Ensure items_per_page is defined
        Config::set('app.items_per_page', 10);
        Config::set('app.market_currency', 'RWF');
        Config::set('app.date_format', 'd M Y');
        Config::set('app.datetime_format', 'd M Y H:i:s');
        Config::set('app.market_name', 'Kigali City Market');
        Config::set('app.market_location', 'Kigali, Rwanda');
    }

    public function boot(): void
    {
        // Share notification count with all views (for sidebar)
        view()->composer('*', function ($view) {
            try {
                $notifCount = \App\Models\Notification::unreadCount();
                $view->with('global_notif_count', $notifCount);
            } catch (\Exception $e) {
                $view->with('global_notif_count', 0);
            }
        });
    }
}
