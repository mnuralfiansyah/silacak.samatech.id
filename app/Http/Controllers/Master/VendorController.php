<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\VendorImport;
use App\Models\Vendor;
use App\Exports\VendorsExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class VendorController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return VendorImport::class;
    }

    protected function ruteImport(): string
    {
        return 'vendors';
    }






    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.vendors')->only(['index', 'show']);
        $this->middleware('permission:view.vendors')->only(['export']);
        $this->middleware('permission:create.vendors')->only(['create', 'store']);
        $this->middleware('permission:edit.vendors')->only(['edit', 'update']);
        $this->middleware('permission:delete.vendors')->only(['destroy', 'forceDelete', 'restore']);
    }

    /**
     * Export vendor list to Excel (.xlsx)
     */
    public function export(Request $request)
    {
        return Excel::download(new VendorsExport($request), 'vendors.xlsx');
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        // $query = Vendor::query();

         $query = $this->applyPenyediaScope(Vendor::query(), $request->user());


        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $vendors = $query->paginate($perPage);



        return view('master.vendor.index', compact('vendors'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        return view('master.vendor.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Samakan gaya: empty string -> null
        if ($request->kode_vendor === '') {
            $request->merge(['kode_vendor' => null]);
        }
        if ($request->no_wa === '') {
            $request->merge(['no_wa' => null]);
        }
        if ($request->alamat === '') {
            $request->merge(['alamat' => null]);
        }

        $validator = Validator::make($request->all(), [
            'kode_vendor' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if ($value !== null) {
                        $exists = Vendor::withTrashed()
                            ->where('kode_vendor', $value)
                            ->whereNull('deleted_at') // hanya cek yang belum di-soft delete
                            ->exists();
                        if ($exists) {
                            $fail('Kode vendor sudah digunakan');
                        }
                    }
                }
            ],
            'nama_vendor' => 'required|string|max:255',
            'no_wa' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'alamat' => 'nullable|string|max:1000',
        ], [
            'nama_vendor.required' => 'Nama vendor wajib diisi',
            'kode_vendor.max' => 'Kode vendor maksimal 255 karakter',
            'no_wa.max' => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex' => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'alamat.max' => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan vendor. Periksa kembali data yang diinputkan.');
        }

        // Normalisasi nomor WA ke format 62
        $normalizeWA = function (?string $raw) {
            if (!$raw) return null;
            $s = preg_replace('/[^0-9+]/', '', $raw); // keep digits and +
            if (strlen($s) === 0) return null;
            if ($s[0] === '+') $s = substr($s, 1);
            if (strpos($s, '0') === 0) {           // 08xxx -> 628xxx
                $s = '62' . substr($s, 1);
            } elseif (strpos($s, '62') !== 0) {    // jika bukan 62 atau 0 diawali, jadikan 62 + nomor
                $s = '62' . $s;
            }
            return $s;
        };

        try {
            DB::beginTransaction();

            $data = [
                'kode_vendor' => $request->kode_vendor,
                'nama_vendor' => $request->nama_vendor,
                'no_wa'       => $normalizeWA($request->no_wa),
                'alamat'      => $request->alamat,
            ];

            $vendor = Vendor::create($data);

            $vendor->update([
                'penyedia_id'=>$request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);


            DB::commit();

            return redirect()->route('vendors.index')
                ->with('success', 'Vendor ' . $vendor->nama_vendor . ' berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan vendor: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $vendor = Vendor::with(['creator', 'updater', 'deleter'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.vendor.show', compact('vendor'));
        } catch (\Exception $e) {
            return redirect()->route('vendors.index')
                ->with('error', 'Vendor tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Vendor $vendor)
    {
        return view('master.vendor.edit', compact('vendor'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vendor $vendor)
    {
        // Empty string -> null
        foreach (['kode_vendor', 'no_wa', 'alamat'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'kode_vendor' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($vendor) {
                    if ($value !== null) {
                        $exists = Vendor::withTrashed()
                            ->where('kode_vendor', $value)
                            ->whereNull('deleted_at')
                            ->where('id', '!=', $vendor->id)
                            ->exists();
                        if ($exists) {
                            $fail('Kode vendor sudah digunakan');
                        }
                    }
                }
            ],
            'nama_vendor' => 'required|string|max:255',
            'no_wa'       => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'alamat'      => 'nullable|string|max:1000',
        ], [
            'nama_vendor.required' => 'Nama vendor wajib diisi',
            'kode_vendor.max'      => 'Kode vendor maksimal 255 karakter',
            'no_wa.max'            => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex'          => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'alamat.max'           => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui vendor. Periksa kembali data yang diinputkan.');
        }

        // Normalisasi nomor WA
        $normalizeWA = function (?string $raw) {
            if (!$raw) return null;
            $s = preg_replace('/[^0-9+]/', '', $raw);
            if ($s === '') return null;
            if ($s[0] === '+') $s = substr($s, 1);
            if (strpos($s, '0') === 0) {
                $s = '62' . substr($s, 1);
            } elseif (strpos($s, '62') !== 0) {
                $s = '62' . $s;
            }
            return $s;
        };

        try {
            DB::beginTransaction();

            $payload = [
                'kode_vendor' => $request->kode_vendor,
                'nama_vendor' => $request->nama_vendor,
                'no_wa'       => $normalizeWA($request->no_wa),
                'alamat'      => $request->alamat,
            ];

            $vendor->update($payload);

            DB::commit();

            return redirect()->route('vendors.index')
                ->with('success', 'Vendor ' . $vendor->nama_vendor . ' berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui vendor: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $vendor = Vendor::findOrFail($id);
            $namaVendor = $vendor->nama_vendor;
            $vendor->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Vendor "' . $namaVendor . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus vendor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific vendor.
     */
    public function audits(string $id)
    {
        try {
            $vendor = Vendor::findOrFail($id);
            $audits = $vendor->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

            $vendor = Vendor::withTrashed()->findOrFail($id);
            $vendor->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Vendor berhasil dipulihkan',
                'data' => $vendor
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan vendor',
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

            $vendor = Vendor::withTrashed()->findOrFail($id);
            $vendor->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Vendor berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus vendor permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
