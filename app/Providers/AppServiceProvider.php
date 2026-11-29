<?php

namespace App\Providers;

use App\Models\AppNotification;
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
        View::composer('partials.topbar', function ($view) {
            $count = 0;

            if (auth()->check()) {
                $count = AppNotification::where(function ($q) {
                        $q->where('user_id', auth()->id())->orWhereNull('user_id');
                    })
                    ->where('is_read', false)
                    ->count();
            }

            $view->with('unreadNotificationsCount', $count);
        });
    }
}