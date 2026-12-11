<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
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
        View::composer(['layouts.template-home', 'dashboard'], function ($view): void {
            if (! Auth::check()) {
                $view->with([
                    'navUnreadNotificationsCount' => 0,
                    'navRecentNotifications' => collect(),
                ]);

                return;
            }

            $userId = (int) Auth::id();

            $unreadCount = Notification::query()
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->count();

            $recent = Notification::query()
                ->where('user_id', $userId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();

            $view->with([
                'navUnreadNotificationsCount' => $unreadCount,
                'navRecentNotifications' => $recent,
            ]);
        });
    }
}
