<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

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
        foreach ([
            'id',
            'user',
            'role',
            'company',
            'document',
            'department',
            'designation',
            'employee',
            'vehicle',
            'advance',
            'record',
            'recordId',
            'carryForward',
        ] as $parameter) {
            Route::pattern($parameter, '[0-9]+');
        }
    }
}
