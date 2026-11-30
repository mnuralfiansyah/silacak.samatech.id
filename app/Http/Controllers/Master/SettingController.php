<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class SettingController extends Controller
{

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.settings')->only(['index', 'show']);
        $this->middleware('permission:create.settings')->only(['create', 'store']);
        $this->middleware('permission:edit.settings')->only(['edit', 'update']);
        $this->middleware('permission:delete.settings')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $query = Setting::query();

        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = in_array($request->get('sort_by'), ['created_at', 'nama_setting', 'deskripsi'], true)
            ? $request->get('sort_by')
            : 'created_at';
        $sortOrder = $request->get('sort_order') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $settings = $query->paginate($perPage);



        return view('master.setting.index', compact('settings'));
    }

    /**
     * Export daftar setting ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['nama_setting','deskripsi','created_at'];
        $headings = ['Nama Setting','Deskripsi','Dibuat Pada'];
        $export = new GenericModelExport(Setting::class, $request, $columns, $headings, 'settings.xlsx');
        return Excel::download($export, 'settings.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        return view('master.setting.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Samakan gaya: empty string -> null
     
        if ($request->deskripsi === '') {
            $request->merge(['deskripsi' => null]);
        }

        $validator = Validator::make($request->all(), [

            'nama_setting' => $this->aturanNamaSetting(),
            'deskripsi' => 'nullable|string|max:1000',
        ], $this->pesanValidasi());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan setting. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            $data = [

                'nama_setting' => $request->nama_setting,

                'deskripsi'      => $request->deskripsi,
            ];

            $setting = Setting::create($data);

            DB::commit();

            return redirect()->route('settings.index')
                ->with('success', 'Setting "' . $setting->nama_setting . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan setting: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $setting = Setting::with(['creator', 'updater', 'deleter'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.setting.show', compact('setting'));
        } catch (\Exception $e) {
            return redirect()->route('settings.index')
                ->with('error', 'Setting tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Setting $setting)
    {
        if (Setting::isSystemKey($setting->nama_setting)) {
            return $this->arahkanKeSettingPerusahaan();
        }

        return view('master.setting.edit', compact('setting'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Setting $setting)
    {
        if (Setting::isSystemKey($setting->nama_setting)) {
            return $this->arahkanKeSettingPerusahaan();
        }

        // Empty string -> null
        if ($request->deskripsi === '') {
            $request->merge(['deskripsi' => null]);
        }

        $validator = Validator::make($request->all(), [

            'nama_setting' => $this->aturanNamaSetting($setting->id),
            'deskripsi'      => 'nullable|string|max:1000',
        ], $this->pesanValidasi());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui setting. Periksa kembali data yang diinputkan.');
        }



        try {
            DB::beginTransaction();

            $payload = [
                'nama_setting' => $request->nama_setting,
                'deskripsi'      => $request->deskripsi,
            ];

            $setting->update($payload);

            DB::commit();

            return redirect()->route('settings.index')
                ->with('success', 'Setting "' . $setting->nama_setting . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui setting: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $setting = Setting::findOrFail($id);
            $namaSetting = $setting->nama_setting;

            if (Setting::isSystemKey($namaSetting)) {
                DB::rollBack();

                return $this->tolakSettingSistem();
            }

            $setting->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Setting "' . $namaSetting . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus setting',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific setting.
     */
    public function audits(string $id)
    {
        try {
            $setting = Setting::findOrFail($id);
            $audits = $setting->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

    /**
     * Restore soft deleted resource.
     */
    public function restore(string $id)
    {
        try {
            DB::beginTransaction();

            $setting = Setting::withTrashed()->findOrFail($id);

            $sudahAda = Setting::query()
                ->where('nama_setting', $setting->nama_setting)
                ->whereKeyNot($setting->id)
                ->exists();

            if ($sudahAda) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Setting "' . $setting->nama_setting . '" sudah ada, tidak bisa dipulihkan.',
                ], 422);
            }

            $setting->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Setting berhasil dipulihkan',
                'data' => $setting
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan setting',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Force delete (permanent delete).
     */
    public function forceDelete(string $id)
    {
        try {
            DB::beginTransaction();

            $setting = Setting::withTrashed()->findOrFail($id);

            if (Setting::isSystemKey($setting->nama_setting) && ! $setting->trashed()) {
                DB::rollBack();

                return $this->tolakSettingSistem();
            }

            $setting->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Setting berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus setting permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Nama setting harus unik dan tidak boleh memakai nama setting sistem
     * (nama aplikasi, perusahaan, kop surat) yang dikelola di Setting Perusahaan.
     */
    private function aturanNamaSetting(?int $abaikanId = null): array
    {
        $unik = Rule::unique('settings', 'nama_setting')->whereNull('deleted_at');

        if ($abaikanId !== null) {
            $unik->ignore($abaikanId);
        }

        return ['required', 'string', 'max:255', Rule::notIn(Setting::systemKeys()), $unik];
    }

    private function pesanValidasi(): array
    {
        return [
            'nama_setting.required' => 'Nama setting wajib diisi',
            'nama_setting.not_in' => 'Nama setting ini dipakai sistem. Ubah lewat menu Setting Perusahaan.',
            'nama_setting.unique' => 'Nama setting sudah ada',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter',
        ];
    }

    private function arahkanKeSettingPerusahaan()
    {
        return redirect()->route('perusahaan.edit')
            ->with('info', 'Setting ini diubah lewat halaman Setting Perusahaan.');
    }

    private function tolakSettingSistem()
    {
        return response()->json([
            'success' => false,
            'message' => 'Setting ini dipakai sistem dan tidak boleh dihapus. Ubah isinya lewat menu Setting Perusahaan.',
        ], 422);
    }
}
