<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Perusahaan;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PerusahaanController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.settings')->only(['edit']);
        $this->middleware('permission:edit.settings')->only(['update']);
    }

    public function edit()
    {
        $setting = (object) [
            'app_name' => Setting::appName(),
            'app_tagline' => Setting::appTagline(),
            'nama_perusahaan' => Setting::companyName(),
            'alamat' => Setting::companyAddress(),
            'telepon' => Setting::companyPhone(),
            'penanda_tangan' => Setting::signerName(),
            'jabatan_penanda_tangan' => Setting::signerTitle(),
            'nomor_kontrak' => Setting::contractNumber(),
            'kop_surat' => Setting::kopSuratDataUri(),
        ];

        return view('master.perusahaan.edit', compact('setting'));
    }

    public function update(Request $request)
    {
        foreach (['app_tagline', 'alamat', 'telepon', 'penanda_tangan', 'jabatan_penanda_tangan', 'nomor_kontrak'] as $field) {
            if ($request->input($field) === '') {
                $request->merge([$field => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'app_name' => 'required|string|max:255',
            'app_tagline' => 'nullable|string|max:255',
            'nama_perusahaan' => 'required|string|max:255',
            'alamat' => 'nullable|string|max:1000',
            'telepon' => 'nullable|string|max:100',
            'penanda_tangan' => 'nullable|string|max:255',
            'jabatan_penanda_tangan' => 'nullable|string|max:255',
            'nomor_kontrak' => 'nullable|string|max:255',
            'kop_surat' => 'nullable|file|image|mimes:jpg,jpeg,png|max:2048',
            'hapus_kop_surat' => 'nullable|boolean',
        ], [
            'app_name.required' => 'Nama aplikasi wajib diisi',
            'app_name.max' => 'Nama aplikasi maksimal 255 karakter',
            'app_tagline.max' => 'Keterangan aplikasi maksimal 255 karakter',
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi',
            'nama_perusahaan.max' => 'Nama perusahaan maksimal 255 karakter',
            'alamat.max' => 'Alamat maksimal 1000 karakter',
            'telepon.max' => 'Telepon maksimal 100 karakter',
            'penanda_tangan.max' => 'Nama penanda tangan maksimal 255 karakter',
            'jabatan_penanda_tangan.max' => 'Jabatan penanda tangan maksimal 255 karakter',
            'nomor_kontrak.max' => 'Nomor kontrak maksimal 255 karakter',
            'kop_surat.image' => 'Kop surat harus berupa gambar',
            'kop_surat.mimes' => 'Kop surat harus berformat JPG atau PNG',
            'kop_surat.max' => 'Ukuran kop surat maksimal 2 MB',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui setting perusahaan. Periksa kembali data yang diinputkan.');
        }

        $kopLama = Setting::kopSuratPath();
        $kopBaru = null;

        if ($request->hasFile('kop_surat')) {
            $kopBaru = $request->file('kop_surat')->store(Setting::KOP_SURAT_DIRECTORY, 'public');

            if (! $kopBaru) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Gagal menyimpan gambar kop surat.');
            }
        }

        $hapusKop = $kopBaru === null && $request->boolean('hapus_kop_surat');

        try {
            DB::beginTransaction();

            Setting::setValue(Setting::KEY_APP_NAME, $request->app_name);
            Setting::setValue(Setting::KEY_APP_TAGLINE, $request->app_tagline);
            Setting::setValue(Setting::KEY_COMPANY_NAME, $request->nama_perusahaan);
            Setting::setValue(Setting::KEY_COMPANY_ADDRESS, $request->alamat);
            Setting::setValue(Setting::KEY_COMPANY_PHONE, $request->telepon);
            Setting::setValue(Setting::KEY_SIGNER_NAME, $request->penanda_tangan);
            Setting::setValue(Setting::KEY_SIGNER_TITLE, $request->jabatan_penanda_tangan);
            Setting::setValue(Setting::KEY_CONTRACT_NUMBER, $request->nomor_kontrak);

            if ($kopBaru !== null) {
                Setting::setValue(Setting::KEY_KOP_SURAT, $kopBaru);
            } elseif ($hapusKop) {
                Setting::setValue(Setting::KEY_KOP_SURAT, null);
            }

            // Tabel perusahaan disamakan agar data lama tetap konsisten.
            if (Schema::hasTable('perusahaan')) {
                $perusahaan = Perusahaan::query()->find(1) ?? new Perusahaan();
                $perusahaan->fill([
                    'nama_perusahaan' => $request->nama_perusahaan,
                    'alamat' => $request->alamat,
                ]);
                $perusahaan->save();
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Setting::forgetLoadedValues();

            if ($kopBaru !== null) {
                Storage::disk('public')->delete($kopBaru);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui setting perusahaan: ' . $e->getMessage());
        }

        // File kop lama baru dihapus setelah data tersimpan. Gambar bawaan di
        // folder public/ (bukan hasil unggahan) tidak pernah dihapus.
        if (($kopBaru !== null || $hapusKop) && $kopLama !== $kopBaru && Setting::isUploadedKopSurat($kopLama)) {
            Storage::disk('public')->delete($kopLama);
        }

        return redirect()->route('perusahaan.edit')
            ->with('success', 'Setting perusahaan berhasil diperbarui');
    }
}
