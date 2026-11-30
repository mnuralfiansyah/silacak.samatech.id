<?php

namespace App\Http\Routes;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Reporting\CustomerOrderReportController;
use App\Http\Controllers\Reporting\LaporanProgresController;
use App\Http\Controllers\Reporting\PurchaseOrderReceivingReportController;

class ReportingRoute
{
    public static function register()
    {
        Route::middleware(['auth'])->group(function () {
            Route::get('/reports/customer-orders', [CustomerOrderReportController::class, 'index'])
                ->name('reports.customer_order')
                ->middleware('permission:view.laporan_order_sekolah');
            Route::get('/reports/customer-orders/export', [CustomerOrderReportController::class, 'export'])
                ->name('reports.customer_order.export')
                ->middleware('permission:view.laporan_order_sekolah');

            Route::get('/reports/progres', [LaporanProgresController::class, 'index'])
                ->name('laporan_progres.index')
                ->middleware('permission:view.laporan_progres');

            Route::get('/reports/purchase-orders', [PurchaseOrderReceivingReportController::class, 'index'])
                ->name('reports.purchase_order_receiving')
                ->middleware('permission:view.purchase_orders');
            Route::get('/reports/purchase-orders/{id}', [PurchaseOrderReceivingReportController::class, 'show'])
                ->name('reports.purchase_order_receiving.show')
                ->middleware('permission:view.purchase_orders');
        });
    }
}
