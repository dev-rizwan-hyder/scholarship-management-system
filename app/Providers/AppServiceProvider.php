<?php

namespace App\Providers;

use App\Models\StudentQuery;
use App\Models\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Phase 5: unread counts for the shared layout (bell + badges).
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            if (!$user) {
                $view->with('unreadNotificationCount', 0);
                $view->with('unreadQueryCount', 0);
                return;
            }

            // Guarded so a not-yet-migrated database (e.g. fresh deploy
            // before `php artisan migrate`) renders with zero counts
            // instead of failing every page with a missing-table 500.
            $view->with('unreadNotificationCount', Schema::hasTable('notifications')
                ? Notification::where('notifiable_type', \App\Models\User::class)
                    ->where('notifiable_id', $user->id)
                    ->whereNull('read_at')
                    ->count()
                : 0);

            $view->with('unreadQueryCount', Schema::hasTable('student_queries')
                ? ($user->isAdmin()
                    ? StudentQuery::where('status', 'open')->count()
                    : ($user->isStudent()
                        ? StudentQuery::where('student_id', $user->id)->where('status', 'replied')->count()
                        : 0))
                : 0);
        });
    }
}
