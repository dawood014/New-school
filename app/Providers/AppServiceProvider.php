<?php

namespace App\Providers;

use App\Models\ParentGuardian;
use App\Models\SchoolSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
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
        Paginator::useTailwind();

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('whatsapp-webhook', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        Route::bind('parent', fn ($value) => ParentGuardian::query()->findOrFail($value));

        View::composer('*', function ($view) {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }

            try {
                $view->with('schoolSetting', SchoolSetting::query()->first());
            } catch (\Throwable) {
                $view->with('schoolSetting', null);
            }

            if (auth()->check()) {
                auth()->user()->loadMissing('role.permissions');
            }
        });
    }
}
