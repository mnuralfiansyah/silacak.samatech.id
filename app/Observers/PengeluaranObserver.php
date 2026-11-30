<?php

namespace App\Observers;

use App\Models\Pengeluaran;
use App\Services\SuratJalanKoliSyncService;

class PengeluaranObserver
{
    public function updated(Pengeluaran $sorting): void
    {
        if ($sorting->wasChanged('jumlah_koli')) {
            app(SuratJalanKoliSyncService::class)->syncForSorting($sorting);
        }
    }
}
