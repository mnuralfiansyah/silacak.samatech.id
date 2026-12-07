<?php

namespace App\Http\Controllers\Outbound;

use App\Exports\TemplateOrderSekolah;
use App\Http\Controllers\Controller;
use App\Imports\OrderSekolah\ImportOrderSekolah;
use App\Support\ProyekAktif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Import Order Sekolah dari Excel, dua langkah:
 *  1. pratinjau: file diunggah dan disimpan sementara, lalu halaman import menampilkan hasil
 *     pemeriksaannya. Belum ada yang tersimpan ke database.
 *  2. simpan: file yang sama diperiksa ulang; hanya bila hasilnya sama persis dengan pratinjau
 *     yang dilihat user (sidik sama) dan tanpa kesalahan, semua order disimpan dalam satu
 *     transaksi. Gagal di mana pun berarti tidak ada yang tersimpan.
 */
class ImportOrderSekolahController extends Controller
{
    private const SESI = 'import_order_sekolah';

    private const FOLDER = 'import-order-sekolah';

    private const DISK = 'local';

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:create.customer_orders');
    }

    public function form(Request $request)
    {
        $sesi = $this->sesi($request);
        $hasil = null;

        if ($sesi) {
            @set_time_limit(300);
            $this->naikkanBatasMemori('1024M');
            $hasil = $this->buatImport($request)->periksa($this->pathFile($sesi));
        }

        return view('outbound.customer_orders.import', [
            'sesi' => $sesi,
            'hasil' => $hasil,
            'proyek' => ProyekAktif::proyek(),
        ]);
    }

    public function template(Request $request)
    {
        // ?format=sekolah: satu baris per sekolah tanpa data siswa. Bawaan: satu baris per siswa.
        $template = new TemplateOrderSekolah($this->buatImport($request), $request->query('format') === 'sekolah');

        return response()->download($template->simpanSementara(), $template->namaFile())->deleteFileAfterSend();
    }

    public function pratinjau(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.file' => 'File gagal diunggah, coba lagi.',
            'file.mimes' => 'Format file harus xlsx, xls, atau csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $this->hapusFileSesi($request);
        $this->bersihkanFileLama();

        $file = $request->file('file');
        $ekstensi = strtolower((string) $file->getClientOriginalExtension());
        $ekstensi = match ($ekstensi) {
            'xlsx', 'xls', 'csv' => $ekstensi,
            'txt' => 'csv',
            default => 'xlsx',
        };
        $path = $file->storeAs(self::FOLDER, Str::uuid() . '.' . $ekstensi, self::DISK);
        if ($path === false) {
            return redirect()->route('customer_orders.import')->with('error', 'File gagal disimpan sementara di server. Coba lagi.');
        }

        $request->session()->put(self::SESI, [
            'path' => $path,
            'nama_file' => mb_substr($file->getClientOriginalName(), 0, 150),
            'token' => Str::random(32),
            'proyek_id' => ProyekAktif::idUntukDataBaru(),
            'user_id' => $request->user()->id,
            'diunggah' => now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->format('d-m-Y H:i'),
        ]);

        return redirect()->route('customer_orders.import');
    }

    public function simpan(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'sidik' => ['required', 'string'],
        ]);

        $kembali = redirect()->route('customer_orders.import');
        $sesi = $this->sesi($request);
        if (! $sesi || ! hash_equals($sesi['token'], (string) $request->input('token'))) {
            return $kembali->with('error', 'Pratinjau ini sudah tidak berlaku (file sudah diganti, dibatalkan, atau sudah disimpan). Tidak ada data yang disimpan.');
        }

        @set_time_limit(600);
        $this->naikkanBatasMemori('1024M');

        $import = $this->buatImport($request);
        $hasil = $import->periksa($this->pathFile($sesi));

        if ($hasil['kesalahan']) {
            return $kembali->with('error', 'Import dibatalkan, tidak ada data yang disimpan: masih ada ' . count($hasil['kesalahan']) . ' kesalahan di file.');
        }
        if (! hash_equals($hasil['sidik'], (string) $request->input('sidik'))) {
            return $kembali->with('warning', 'Data berubah sejak pratinjau ditampilkan (misalnya ada order, sekolah, atau barang yang baru diubah). '
                . 'Tidak ada data yang disimpan. Periksa pratinjau terbaru di bawah, lalu tekan Simpan lagi.');
        }

        try {
            $jumlah = $import->simpan($hasil);
        } catch (RuntimeException $e) {
            return $kembali->with('error', 'Import dibatalkan, tidak ada data yang disimpan: ' . $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return $kembali->with('error', 'Import dibatalkan, tidak ada data yang disimpan: terjadi kesalahan sistem (' . Str::limit($e->getMessage(), 300) . ').');
        }

        $this->hapusFileSesi($request);

        return redirect()->route('customer_orders.index')->with('success', sprintf(
            'Import selesai: %d order sekolah dibuat (%s s.d. %s), %s qty barang, %d data siswa.',
            $jumlah['order'],
            $jumlah['nomor_awal'],
            $jumlah['nomor_akhir'],
            number_format($jumlah['qty'], 0, ',', '.'),
            $jumlah['siswa'],
        ));
    }

    public function batal(Request $request)
    {
        $this->hapusFileSesi($request);

        return redirect()->route('customer_orders.import')->with('success', 'Pratinjau dibatalkan. Tidak ada data yang disimpan.');
    }

    // ------------------------------------------------------------------ bantuan

    private function buatImport(Request $request): ImportOrderSekolah
    {
        $user = $request->user();

        return new ImportOrderSekolah($user, fn (Builder $query) => $this->applyPenyediaScope($query, $user));
    }

    /** Data file yang sedang dipratinjau, atau null bila tidak ada / tidak berlaku lagi. */
    private function sesi(Request $request): ?array
    {
        $sesi = $request->session()->get(self::SESI);
        if (! is_array($sesi) || empty($sesi['path'])) {
            return null;
        }

        // Pindah proyek atau ganti akun: pratinjau lama tidak berlaku.
        if (($sesi['proyek_id'] ?? null) !== ProyekAktif::idUntukDataBaru() || ($sesi['user_id'] ?? null) !== $request->user()?->id
            || ! Storage::disk(self::DISK)->exists($sesi['path'])) {
            $this->hapusFileSesi($request);

            return null;
        }

        return $sesi;
    }

    private function pathFile(array $sesi): string
    {
        return Storage::disk(self::DISK)->path($sesi['path']);
    }

    private function hapusFileSesi(Request $request): void
    {
        $sesi = $request->session()->pull(self::SESI);
        if (is_array($sesi) && ! empty($sesi['path']) && str_starts_with($sesi['path'], self::FOLDER . '/')) {
            Storage::disk(self::DISK)->delete($sesi['path']);
        }
    }

    /** File pratinjau yang ditinggalkan lebih dari sehari dihapus. */
    private function bersihkanFileLama(): void
    {
        $disk = Storage::disk(self::DISK);
        $batas = now()->subDay()->getTimestamp();
        foreach ($disk->files(self::FOLDER) as $path) {
            try {
                if ($disk->lastModified($path) < $batas) {
                    $disk->delete($path);
                }
            } catch (Throwable) {
                // file sudah dihapus proses lain
            }
        }
    }

    private function naikkanBatasMemori(string $batas): void
    {
        $sekarang = ini_get('memory_limit');
        if ($sekarang === '-1') {
            return;
        }
        $keByte = fn (string $v) => (int) $v * match (strtolower(substr(trim($v), -1))) {
            'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1,
        };
        if ($keByte((string) $sekarang) < $keByte($batas)) {
            @ini_set('memory_limit', $batas);
        }
    }
}
