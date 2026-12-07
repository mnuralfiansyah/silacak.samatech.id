<?php

namespace App\Http\Controllers\Outbound;

use App\Exports\RekapBarangOrderSekolah;
use App\Http\Controllers\Controller;
use App\Imports\OrderSekolah\CocokkanOrderSekolah;
use App\Imports\OrderSekolah\ImportOrderSekolah;
use App\Support\ProyekAktif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cek data order sekolah di sistem terhadap data manual:
 *  - Cocokkan Excel: unggah file per siswa (format Import Order Sekolah), tampilkan semua
 *    perbedaan per sekolah. Tidak menyimpan apa pun.
 *  - Rekap Barang: Excel satu baris per order dengan qty tiap barang, untuk dibandingkan dengan
 *    rekap manual (sheet Ringkasan / rekap dinas).
 */
class CocokkanOrderSekolahController extends Controller
{
    private const FOLDER = 'cocokkan-order-sekolah';

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.customer_orders');
    }

    public function form()
    {
        return view('outbound.customer_orders.cocokkan', ['hasil' => null, 'namaFile' => null, 'proyek' => ProyekAktif::proyek()]);
    }

    public function cocokkan(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'Format file harus xlsx, xls, atau csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        @set_time_limit(300);
        $file = $request->file('file');
        $ekstensi = match (strtolower((string) $file->getClientOriginalExtension())) {
            'xls' => 'xls',
            'csv', 'txt' => 'csv',
            default => 'xlsx',
        };
        $path = $file->storeAs(self::FOLDER, Str::uuid() . '.' . $ekstensi, 'local');

        try {
            $hasil = (new CocokkanOrderSekolah($this->buatImport($request), $this->penyaring($request)))
                ->bandingkan(Storage::disk('local')->path($path));
        } finally {
            Storage::disk('local')->delete($path);
        }

        return view('outbound.customer_orders.cocokkan', [
            'hasil' => $hasil,
            'namaFile' => $file->getClientOriginalName(),
            'proyek' => ProyekAktif::proyek(),
        ]);
    }

    public function rekap(Request $request)
    {
        $rekap = new RekapBarangOrderSekolah($this->buatImport($request), $this->penyaring($request));

        return response()->download($rekap->simpanSementara(), $rekap->namaFile())->deleteFileAfterSend();
    }

    private function buatImport(Request $request): ImportOrderSekolah
    {
        return new ImportOrderSekolah($request->user(), $this->penyaring($request));
    }

    private function penyaring(Request $request): \Closure
    {
        $user = $request->user();

        return fn (Builder $query) => $this->applyPenyediaScope($query, $user);
    }
}
