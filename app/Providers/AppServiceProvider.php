<?php

namespace App\Providers;

use App\Models\ParentGuardian;
use App\Models\SchoolSetting;
use Illuminate\Pagination\Paginator;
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
