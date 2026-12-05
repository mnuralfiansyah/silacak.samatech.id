<?php

namespace App\Http\Controllers\Concerns;

use App\Exports\TemplateImportExport;
use App\Imports\Master\ImportMaster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;

/**
 * Download template, form import, dan proses import Excel untuk satu master data.
 *
 * Controller yang memakai trait ini cukup menyebut kelas import dan nama rutenya. Rutenya
 * (<rute>.template, <rute>.import, <rute>.import.submit) didaftarkan di routes/web.php.
 * Import dan isi template mengikuti user yang login: proyek aktif lewat global scope model, dan
 * penyedia lewat applyPenyediaScope() yang sama dengan halaman index.
 */
trait ImportExcel
{
    /** @return class-string<ImportMaster> */
    abstract protected function kelasImport(): string;

    /** Awalan nama rute, misalnya "vendors". */
    abstract protected function ruteImport(): string;

    public function template(Request $request)
    {
        $import = $this->buatImport($request);

        return Excel::download(new TemplateImportExport($import), $import->namaFileTemplate());
    }

    public function importForm(Request $request)
    {
        return view('master.import', [
            'import' => $this->buatImport($request),
            'rute' => $this->ruteImport(),
            'hasil' => session('hasil_import'),
        ]);
    }

    public function importSubmit(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ], [
            'file.required' => 'File Excel wajib diunggah',
            'file.file' => 'File gagal diunggah, coba lagi',
            'file.mimes' => 'Format file harus xlsx/xls/csv',
            'file.max' => 'Ukuran file maksimal 5 MB',
        ]);

        $import = $this->buatImport($request);
        $kembali = redirect()->route($this->ruteImport() . '.import');

        try {
            $hasil = $import->jalankan($request->file('file'));
        } catch (QueryException $e) {
            report($e);

            return $kembali->with('error', 'Import gagal, tidak ada data yang disimpan: terjadi kesalahan database (' . $e->getMessage() . ').');
        } catch (\RuntimeException $e) {
            return $kembali->with('error', 'Import gagal, tidak ada data yang disimpan: ' . $e->getMessage());
        } catch (SpreadsheetException $e) {
            return $kembali->with('error', 'File tidak bisa dibaca. Pastikan file berformat Excel (.xlsx/.xls) atau CSV dan tidak rusak.');
        } catch (\Throwable $e) {
            report($e);

            return $kembali->with('error', 'Import gagal, tidak ada data yang disimpan: ' . $e->getMessage());
        }

        $jumlahBaris = count($hasil['dibuat']) + count($hasil['diperbarui']) + $hasil['tidak_berubah'] + count($hasil['gagal']);
        if ($jumlahBaris === 0) {
            return $kembali->with('warning', 'Tidak ada data yang diimport: file tidak berisi baris data di bawah baris judul kolom.');
        }

        $ringkasan = sprintf(
            'Import %s selesai: %d baru, %d diperbarui, %d tidak berubah, %d baris gagal.',
            $import->nama(),
            count($hasil['dibuat']),
            count($hasil['diperbarui']),
            $hasil['tidak_berubah'],
            count($hasil['gagal'])
        );
        if ($hasil['akun_dibuat'] || $hasil['akun_dilewati']) {
            $ringkasan .= sprintf(' %d akun login dibuat.', count($hasil['akun_dibuat']));
        }

        return $kembali
            ->with('hasil_import', $hasil)
            ->with(count($hasil['gagal']) ? 'warning' : 'success', $ringkasan);
    }

    protected function buatImport(Request $request): ImportMaster
    {
        $user = $request->user();
        $kelas = $this->kelasImport();

        return new $kelas($user, fn (Builder $query) => $this->applyPenyediaScope($query, $user));
    }
}
