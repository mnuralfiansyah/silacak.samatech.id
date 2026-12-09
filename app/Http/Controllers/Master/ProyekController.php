<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Proyek;
use App\Models\Setting;
use App\Models\User;
use App\Support\KurirPinGate;
use App\Support\ProyekAktif;
use App\Support\TemaSidebar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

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
            'temaDipakai' => $this->temaDipakai(),
        ]);
    }

    /**
     * Tema sidebar yang sudah dipakai proyek lain: tema => [kode proyek]. Ditandai di pemilih tema
     * supaya warna menu samping antar proyek tidak kembar (tetap boleh dipilih).
     *
     * @return array<string, list<string>>
     */
    private function temaDipakai(?Proyek $kecuali = null): array
    {
        return Proyek::query()
            ->whereNotNull('tema_sidebar')
            ->when($kecuali?->exists, fn ($q) => $q->whereKeyNot($kecuali->id))
            ->orderBy('kode')
            ->get(['id', 'kode', 'tema_sidebar'])
            ->groupBy('tema_sidebar')
            ->map(fn ($daftar) => $daftar->pluck('kode')->all())
            ->sortKeys()
            ->all();
    }

    /**
     * Proyek baru sekaligus akun admin pertamanya (role admin, terhubung ke proyek ini), supaya
     * proyek langsung bisa dipakai tanpa superadmin membuat akun di dalam proyek.
     */
    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $proyek = DB::transaction(function () use ($request, $data) {
            $proyek = new Proyek($data);
            $this->simpanGambar($request, $proyek);
            $proyek->aturPinKurir($request->input('pin_kurir'));
            $proyek->save();

            $admin = User::forceCreate([
                'name' => trim($data['admin_name']),
                'username' => trim($data['admin_username']),
                'email' => filled($data['admin_email'] ?? null) ? trim($data['admin_email']) : null,
                'password' => $data['admin_password'], // di-hash oleh cast model User
                'email_verified_at' => now(),
                'proyek_id' => $proyek->id,
            ]);
            $admin->syncRoles([$this->roleAdmin()]);

            return $proyek;
        });

        return redirect()->route('proyek.index')
            ->with('success', 'Proyek "' . $proyek->namaTampil() . '" berhasil ditambahkan. Akun admin: '
                . trim($data['admin_username']) . ' (role admin, hanya untuk proyek ini).');
    }

    /** Role admin bawaan (dipakai semua proyek). Dibuat dengan semua izin bila belum ada, seperti seeder. */
    private function roleAdmin(): Role
    {
        $role = Role::query()->whereNull('proyek_id')->where('name', 'admin')->where('guard_name', 'web')->first();
        if ($role) {
            return $role;
        }

        $role = Role::query()->create(['name' => 'admin', 'guard_name' => 'web', 'proyek_id' => null]);
        $role->syncPermissions(Permission::query()->where('guard_name', 'web')->pluck('name')->all());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role;
    }

    public function edit(Proyek $proyek)
    {
        return view('master.proyek.form', ['proyek' => $proyek, 'temaDipakai' => $this->temaDipakai($proyek)]);
    }

    public function update(Request $request, Proyek $proyek)
    {
        $data = $this->validasi($request, $proyek);
        $proyek->fill($data);
        $this->simpanGambar($request, $proyek);
        // PIN kurir: kosong = tetap, centang hapus = kembali ke PIN umum.
        if ($request->boolean('hapus_pin_kurir')) {
            $proyek->aturPinKurir(null);
        } elseif ($request->filled('pin_kurir')) {
            $proyek->aturPinKurir($request->input('pin_kurir'));
        }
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
        foreach (['tanggal_selesai', 'tagline', 'alamat', 'telepon', 'penandatangan_nama', 'penandatangan_jabatan', 'nomor_kontrak', 'warna', 'tema_sidebar'] as $field) {
            if ($request->input($field) === '') {
                $request->merge([$field => null]);
            }
        }

        // Akun admin pertama hanya diminta saat proyek dibuat.
        $akunAdmin = $proyek ? [] : [
            'admin_name' => 'required|string|max:255',
            'admin_username' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9._\-]+$/', Rule::unique('users', 'username')->whereNull('deleted_at')],
            'admin_email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'admin_password' => 'required|string|min:8|confirmed',
        ];

        return $request->validate($akunAdmin + [
            'pin_kurir' => ['nullable', 'digits:6', $this->aturanPinKurir($proyek)],
            'tema_sidebar' => ['nullable', Rule::in(array_keys(TemaSidebar::TEMA))],
            'hapus_pin_kurir' => 'nullable|boolean',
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
            'admin_name.required' => 'Nama admin proyek wajib diisi',
            'admin_username.required' => 'Username admin proyek wajib diisi',
            'admin_username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, dan tanda minus (tanpa spasi)',
            'admin_username.unique' => 'Username sudah dipakai akun lain',
            'admin_email.email' => 'Format email admin tidak valid',
            'admin_email.unique' => 'Email sudah dipakai akun lain',
            'admin_password.required' => 'Password admin proyek wajib diisi',
            'admin_password.min' => 'Password admin minimal 8 karakter',
            'admin_password.confirmed' => 'Konfirmasi password admin tidak sama',
            'pin_kurir.digits' => 'PIN kurir harus 6 angka',
            'tema_sidebar.in' => 'Tema sidebar tidak dikenal',
        ]);
    }

    /**
     * PIN kurir proyek harus unik antar proyek dan berbeda dari PIN umum: PIN yang diketik kurir
     * tanpa surat jalan tujuan menentukan proyeknya, jadi tidak boleh cocok ke dua proyek.
     */
    private function aturanPinKurir(?Proyek $proyek): \Closure
    {
        return function ($attribute, $value, $fail) use ($proyek) {
            $pin = trim((string) $value);
            if ($pin === '') {
                return;
            }
            $umum = KurirPinGate::configuredPin();
            if ($umum !== null && hash_equals($umum, $pin)) {
                $fail('PIN kurir ini sama dengan PIN kurir umum (APP_KURIR_PASSWORD). Pakai PIN lain.');

                return;
            }
            $lain = Proyek::query()->whereNotNull('pin_kurir')->when($proyek, fn ($q) => $q->whereKeyNot($proyek->id))->get();
            if ($lain->contains(fn (Proyek $p) => $p->cocokPinKurir($pin))) {
                $fail('PIN kurir ini sudah dipakai proyek lain. Pakai PIN lain.');
            }
        };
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
