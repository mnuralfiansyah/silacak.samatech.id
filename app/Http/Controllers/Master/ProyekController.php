<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Proyek;
use App\Models\Setting;
use App\Support\ProyekAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Kelola proyek (hanya superadmin semua proyek) dan pilih proyek dari navbar.
 */
class ProyekController extends Controller
{
    public function index(Request $request)
    {
        $proyeks = Proyek::query()
            ->withCount('users')
            ->when($request->filled('search'), function ($q) use ($request) {
                $cari = '%' . $request->input('search') . '%';
                $q->where(fn ($w) => $w->where('kode', 'like', $cari)
                    ->orWhere('nama_aplikasi', 'like', $cari)
                    ->orWhere('nama_perusahaan', 'like', $cari));
            })
            ->orderByRaw("case when status = 'aktif' then 0 else 1 end")
            ->orderBy('kode')
            ->get();

        return view('master.proyek.index', compact('proyeks'));
    }

    public function create()
    {
        return view('master.proyek.form', [
            'proyek' => new Proyek([
                'status' => 'aktif',
                'tanggal_mulai' => now(),
                'tagline' => Setting::defaultValue(Setting::KEY_APP_TAGLINE),
                'penandatangan_jabatan' => 'Direktur',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $proyek = new Proyek($data);
        $this->simpanGambar($request, $proyek);
        $proyek->save();

        return redirect()->route('proyek.index')
            ->with('success', 'Proyek "' . $proyek->namaTampil() . '" berhasil ditambahkan.');
    }

    public function edit(Proyek $proyek)
    {
        return view('master.proyek.form', compact('proyek'));
    }

    public function update(Request $request, Proyek $proyek)
    {
        $data = $this->validasi($request, $proyek);
        $proyek->fill($data);
        $this->simpanGambar($request, $proyek);
        $proyek->save();

        return redirect()->route('proyek.index')
            ->with('success', 'Proyek "' . $proyek->namaTampil() . '" berhasil diperbarui.');
    }

    /**
     * Superadmin memilih proyek di navbar. Kosong = Semua Proyek.
     */
    public function pilih(Request $request)
    {
        $id = $request->input('proyek_id');

        if ($id) {
            $proyek = Proyek::query()->findOrFail($id);
            ProyekAktif::pilih($proyek->id);
            Setting::forgetLoadedValues();

            return redirect()->route('dashboard')
                ->with('success', 'Anda masuk sebagai proyek ' . $proyek->namaTampil() . '.');
        }

        ProyekAktif::pilih(null);
        Setting::forgetLoadedValues();

        return redirect()->route('dashboard')->with('success', 'Menampilkan semua proyek.');
    }

    private function validasi(Request $request, ?Proyek $proyek = null): array
    {
        foreach (['tanggal_selesai', 'tagline', 'alamat', 'telepon', 'penandatangan_nama', 'penandatangan_jabatan', 'nomor_kontrak', 'warna'] as $field) {
            if ($request->input($field) === '') {
                $request->merge([$field => null]);
            }
        }

        return $request->validate([
            'kode' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_\-]+$/', Rule::unique('proyeks', 'kode')->ignore($proyek?->id)],
            'nama_aplikasi' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'warna' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'nama_perusahaan' => 'required|string|max:255',
            'alamat' => 'nullable|string|max:1000',
            'telepon' => 'nullable|string|max:60',
            'penandatangan_nama' => 'nullable|string|max:255',
            'penandatangan_jabatan' => 'nullable|string|max:255',
            'nomor_kontrak' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(array_keys(Proyek::STATUS))],
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'kop_surat' => 'nullable|file|image|mimes:jpg,jpeg,png|max:2048',
            'logo' => 'nullable|file|image|mimes:jpg,jpeg,png|max:1024',
        ], [
            'kode.required' => 'Kode proyek wajib diisi',
            'kode.regex' => 'Kode proyek hanya boleh huruf kecil, angka, garis bawah, dan tanda minus',
            'kode.unique' => 'Kode proyek sudah dipakai',
            'nama_aplikasi.required' => 'Nama aplikasi wajib diisi',
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai',
            'warna.regex' => 'Warna harus berupa kode hex, misalnya #007bff',
            'kop_surat.image' => 'Kop surat harus berupa gambar',
            'kop_surat.mimes' => 'Kop surat harus berformat JPG atau PNG',
            'kop_surat.max' => 'Ukuran kop surat maksimal 2 MB',
            'logo.image' => 'Logo harus berupa gambar',
            'logo.mimes' => 'Logo harus berformat JPG atau PNG',
            'logo.max' => 'Ukuran logo maksimal 1 MB',
        ]);
    }

    /** Simpan kop surat dan logo yang diunggah; file lama hasil unggahan dihapus. */
    private function simpanGambar(Request $request, Proyek $proyek): void
    {
        unset($proyek->kop_surat, $proyek->logo);

        $gambar = [
            'kop_surat' => ['kop_surat_path', Setting::KOP_SURAT_DIRECTORY],
            'logo' => ['logo_path', Proyek::LOGO_DIRECTORY],
        ];

        foreach ($gambar as $input => [$kolom, $folder]) {
            if (! $request->hasFile($input)) {
                continue;
            }

            $lama = (string) $proyek->{$kolom};
            $baru = $request->file($input)->store($folder, 'public');

            if ($baru) {
                $proyek->{$kolom} = $baru;

                // Hanya file unggahan yang dihapus, bukan gambar bawaan di folder public/.
                if ($lama !== '' && $lama !== $baru && str_starts_with($lama, $folder . '/')) {
                    Storage::disk('public')->delete($lama);
                }
            }
        }
    }
}
