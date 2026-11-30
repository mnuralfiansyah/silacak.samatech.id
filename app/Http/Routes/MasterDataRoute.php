<?php

namespace App\Http\Routes;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;

class MasterDataRoute
{
    public static function register()
    {
        Route::middleware(['auth'])->group(function () {
            // Route::resource('inbound', InboundController::class);
            // Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        });
    }
}
