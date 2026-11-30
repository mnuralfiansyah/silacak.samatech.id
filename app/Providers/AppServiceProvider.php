<?php

namespace App\Providers;

use App\Models\Pengeluaran;
use App\Observers\PengeluaranObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Pagination\Paginator;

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
        Pengeluaran::observe(PengeluaranObserver::class);

        // Use Bootstrap 4 pagination templates to match AdminLTE/Bootstrap UI
        if (method_exists(Paginator::class, 'useBootstrapFour')) {
            Paginator::useBootstrapFour();
        } else {
            // Fallback (Laravel >=9): useBootstrap defaults to Bootstrap 5; still better than Tailwind for AdminLTE
            Paginator::useBootstrap();
        }

        Blade::directive('rupiah', function ($expr) {
            return "<?php echo fupiah($expr); ?>";
        });
    }
}
