<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Support\SiswaColumns;
use App\Exports\SiswaTemplateExport;
use App\Imports\SiswasImport;
use App\Exports\GenericModelExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SiswaController extends Controller
{




    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.siswas')->only(['index', 'show']);
        $this->middleware('permission:create.siswas')->only(['create', 'store']);
        $this->middleware('permission:edit.siswas')->only(['edit', 'update']);
        $this->middleware('permission:delete.siswas')->only(['destroy', 'forceDelete', 'restore']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $query = Siswa::query();

        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $siswas = $query->paginate($perPage);

        return view('master.siswa.index', compact('siswas'));
    }

    /**
     * Export daftar siswa ke Excel.
     */
    public function export(Request $request)
    {
        $headings = \App\Support\SiswaColumns::headings();
        $columns = $headings; // keep same order
        $mapper = function ($row) use ($columns) {
            $vals = [];
            foreach ($columns as $key) {
                $v = data_get($row, $key);
                if ($v instanceof \Carbon\CarbonInterface) {
                    $v = $v->format('Y-m-d');
                }
                // fallback for nama if nama_lengkap kosong
                if ($key === 'nama_lengkap' && empty($v)) {
                    $v = $row->nama;
                }
                $vals[] = $v;
            }
            return $vals;
        };
        $export = new GenericModelExport(Siswa::class, $request, $columns, $headings, 'siswas.xlsx', $mapper);
        return Excel::download($export, 'siswas.xlsx');
    }

    /**
     * Download template import siswa.
     */
    public function template()
    {
        return (new SiswaTemplateExport())->download('template_siswa.xlsx');
    }

    /**
     * Import siswa dari Excel (wajib sesuai template).
     */
    public function importForm()
    {
        return view('master.siswa.import');
    }

    public function importSubmit(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']
        ], [
            'file.required' => 'File Excel wajib diunggah',
            'file.mimes' => 'Format file harus xlsx/xls/csv',
        ]);

        try {
            Excel::import(new SiswasImport, $request->file('file'));
            return redirect()->route('siswas.index')->with('success', 'Import siswa berhasil');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Import gagal: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('master.siswa.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Kosong string -> null
        $nullableFields = [
            // Identitas
            'id_sekolah',
            'nis',
            'nisn',
            'nama',
            'nama_lengkap',
            'nama_panggilan',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'kewarganegaraan',
            'golongan_darah',
            'alamat',
            'alamat_jalan',
            'rt',
            'rw',
            'kelurahan',
            'kecamatan',
            'kota',
            'provinsi',
            'kode_pos',
            'no_hp_siswa',
            'email_siswa',
            'tinggi_badan',
            'berat_badan',
            'bahasa_sehari_hari',
            // Keluarga
            'nama_ayah',
            'nik_ayah',
            'ayah_tempat_lahir',
            'ayah_tanggal_lahir',
            'pekerjaan_ayah',
            'ayah_pendidikan',
            'ayah_penghasilan_per_bulan',
            'ayah_no_hp',
            'nama_ibu',
            'nik_ibu',
            'ibu_tempat_lahir',
            'ibu_tanggal_lahir',
            'pekerjaan_ibu',
            'ibu_pendidikan',
            'ibu_penghasilan_per_bulan',
            'ibu_no_hp',
            'nama_wali',
            'hubungan_wali',
            'wali_pekerjaan',
            'wali_pendidikan',
            'alamat_wali',
            'no_hp_wali',
            // Akademik
            'tahun_masuk',
            'tingkat_kelas',
            'jurusan',
            'status_siswa',
            'nomor_ijazah',
            'tanggal_lulus',
            'kelas_paralel',
            'wali_kelas',
            // Sekolah sebelumnya
            'sekolah_asal',
            'jenjang_sebelumnya',
            'nomor_peserta_ujian_sebelumnya',
            'npsn_sekolah_asal',
            'alamat_sekolah_asal',
            // Kondisi khusus
            'disabilitas',
            'kebutuhan_khusus',
            'prestasi',
            'riwayat_penyakit',
            'nomor_kartu_program_pemerintah',
            'status_tempat_tinggal',
            'transportasi'
        ];
        foreach ($nullableFields as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'nama_lengkap' => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'ayah_tanggal_lahir' => 'nullable|date',
            'ibu_tanggal_lahir' => 'nullable|date',
            'tanggal_lulus' => 'nullable|date',
            'tahun_masuk' => 'nullable|integer|min:1900|max:2100',
            'email_siswa' => 'nullable|email',
            'tinggi_badan' => 'nullable|integer|min:0|max:300',
            'berat_badan' => 'nullable|integer|min:0|max:300',
        ], [
            'nama_lengkap.required' => 'Nama siswa wajib diisi',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan siswa. Periksa kembali data.');
        }

        try {
            DB::beginTransaction();

            // pastikan 'nama' terisi dari nama_lengkap untuk kompatibilitas
            $payload = $request->only($nullableFields);
            $payload['nama'] = $request->nama_lengkap ?? $request->nama;
            $data = $payload;
            $siswa = Siswa::create($data);




            $siswa->update([
                'penyedia_id'=>$request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);
            DB::commit();

            return redirect()->route('siswas.index')
                ->with('success', 'Siswa "' . $siswa->nama . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan siswa: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $siswa = Siswa::with(['creator', 'updater', 'deleter'])->findOrFail($id);
            return view('master.siswa.show', compact('siswa'));
        } catch (\Exception $e) {
            return redirect()->route('siswas.index')
                ->with('error', 'Siswa tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Siswa $siswa)
    {
        return view('master.siswa.edit', compact('siswa'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Siswa $siswa)
    {
        $nullableFields = [
            // Identitas
            'id_sekolah',
            'nis',
            'nisn',
            'nama',
            'nama_lengkap',
            'nama_panggilan',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'kewarganegaraan',
            'golongan_darah',
            'alamat',
            'alamat_jalan',
            'rt',
            'rw',
            'kelurahan',
            'kecamatan',
            'kota',
            'provinsi',
            'kode_pos',
            'no_hp_siswa',
            'email_siswa',
            'tinggi_badan',
            'berat_badan',
            'bahasa_sehari_hari',
            // Keluarga
            'nama_ayah',
            'nik_ayah',
            'ayah_tempat_lahir',
            'ayah_tanggal_lahir',
            'pekerjaan_ayah',
            'ayah_pendidikan',
            'ayah_penghasilan_per_bulan',
            'ayah_no_hp',
            'nama_ibu',
            'nik_ibu',
            'ibu_tempat_lahir',
            'ibu_tanggal_lahir',
            'pekerjaan_ibu',
            'ibu_pendidikan',
            'ibu_penghasilan_per_bulan',
            'ibu_no_hp',
            'nama_wali',
            'hubungan_wali',
            'wali_pekerjaan',
            'wali_pendidikan',
            'alamat_wali',
            'no_hp_wali',
            // Akademik
            'tahun_masuk',
            'tingkat_kelas',
            'jurusan',
            'status_siswa',
            'nomor_ijazah',
            'tanggal_lulus',
            'kelas_paralel',
            'wali_kelas',
            // Sekolah sebelumnya
            'sekolah_asal',
            'jenjang_sebelumnya',
            'nomor_peserta_ujian_sebelumnya',
            'npsn_sekolah_asal',
            'alamat_sekolah_asal',
            // Kondisi khusus
            'disabilitas',
            'kebutuhan_khusus',
            'prestasi',
            'riwayat_penyakit',
            'nomor_kartu_program_pemerintah',
            'status_tempat_tinggal',
            'transportasi'
        ];
        foreach ($nullableFields as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'nama_lengkap' => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'ayah_tanggal_lahir' => 'nullable|date',
            'ibu_tanggal_lahir' => 'nullable|date',
            'tanggal_lulus' => 'nullable|date',
            'tahun_masuk' => 'nullable|integer|min:1900|max:2100',
            'email_siswa' => 'nullable|email',
            'tinggi_badan' => 'nullable|integer|min:0|max:300',
            'berat_badan' => 'nullable|integer|min:0|max:300',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui siswa. Periksa kembali data.');
        }

        try {
            DB::beginTransaction();

            $payload = array_merge(
                ['nama' => $request->nama_lengkap ?? $request->nama],
                $request->only($nullableFields)
            );

            $siswa->update($payload);

            DB::commit();

            return redirect()->route('siswas.index')
                ->with('success', 'Siswa "' . $siswa->nama . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui siswa: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $siswa = Siswa::findOrFail($id);
            $nama = $siswa->nama;
            $siswa->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Siswa "' . $nama . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus siswa',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function audits(string $id)
    {
        try {
            $siswa = Siswa::findOrFail($id);
            $audits = $siswa->audits()->with('user')->orderBy('created_at', 'desc')->get();
            return response()->json([
                'success' => true,
                'message' => 'Audit log berhasil diambil',
                'data' => $audits
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil audit log',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function restore(string $id)
    {
        try {
            DB::beginTransaction();
            $siswa = Siswa::withTrashed()->findOrFail($id);
            $siswa->restore();
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Siswa berhasil dipulihkan',
                'data' => $siswa
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan siswa',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function forceDelete(string $id)
    {
        try {
            DB::beginTransaction();
            $siswa = Siswa::withTrashed()->findOrFail($id);
            $siswa->forceDelete();
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Siswa berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus siswa permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
