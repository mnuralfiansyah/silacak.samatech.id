<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\SekolahImport;
use App\Models\Customer;
use App\Models\Provinsi;
use App\Models\Kota;
use App\Models\Kecamatan;
use App\Models\User;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class CustomerController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return SekolahImport::class;
    }

    protected function ruteImport(): string
    {
        return 'customers';
    }


    private function normalizeWA(?string $raw): ?string
    {
        if (!$raw) {
            return null;
        }

        $s = preg_replace('/[^0-9+]/', '', $raw);
        if ($s === '') {
            return null;
        }

        if ($s[0] === '+') {
            $s = substr($s, 1);
        }

        if (strpos($s, '0') === 0) {
            $s = '62' . substr($s, 1);
        } elseif (strpos($s, '62') !== 0) {
            $s = '62' . $s;
        }

        return $s;
    }

    private function usernameExists(?string $username): bool
    {
        return $username !== null && User::where('username', $username)->exists();
    }

    /** Aturan validasi kolom data pengiriman (form tambah & edit sekolah). */
    private function aturanDataPengiriman(): array
    {
        return [
            'kode_zona' => 'nullable|string|max:20',
            'klaster_area' => 'nullable|string|max:100',
            'jumlah_siswa' => 'nullable|integer|min:0',
            'nama_operator' => 'nullable|string|max:255',
            'no_wa_operator' => 'nullable|string|max:100',
            'link_google_maps' => 'nullable|string|max:2000',
            'catatan' => 'nullable|string|max:1000',
        ];
    }

    private function pesanDataPengiriman(): array
    {
        return [
            'kode_zona.max' => 'Kode zona maksimal 20 karakter',
            'klaster_area.max' => 'Klaster area maksimal 100 karakter',
            'jumlah_siswa.integer' => 'Jumlah siswa harus berupa angka',
            'jumlah_siswa.min' => 'Jumlah siswa tidak boleh negatif',
            'nama_operator.max' => 'Nama guru / operator maksimal 255 karakter',
            'no_wa_operator.max' => 'HP guru / operator maksimal 100 karakter',
            'link_google_maps.max' => 'Link Google Maps maksimal 2000 karakter',
            'catatan.max' => 'Catatan maksimal 1000 karakter',
        ];
    }

    private function dataPengiriman(Request $request): array
    {
        $data = [];
        foreach (array_keys($this->aturanDataPengiriman()) as $kolom) {
            $data[$kolom] = $request->input($kolom);
        }
        $data['kode_zona'] = $data['kode_zona'] !== null ? mb_strtoupper(trim($data['kode_zona'])) : null;

        return $data;
    }



    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.customers')->only(['index', 'show', 'template']);
        $this->middleware('permission:create.customers')->only(['create', 'store', 'importForm', 'importSubmit']);
        $this->middleware('permission:edit.customers')->only(['edit', 'update']);
        $this->middleware('permission:delete.customers')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

      


         $query = $this->applyPenyediaScope(Customer::query(), $request->user());

         $query->with(['provinsi', 'kota', 'kecamatan']);


        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $customers = $query->paginate($perPage);



        return view('master.customer.index', compact('customers'));
    }

    /**
     * Export daftar sekolah (customer) ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['kode_customer','nama_customer','no_wa','alamat'];
        $headings = ['Kode Sekolah','Nama Sekolah','Nomor WA','Alamat','Provinsi','Kota','Kecamatan','NPSN','Nama Kepala Sekolah','WA Kepala Sekolah','Kode Zona','Klaster Area','Jumlah Siswa','Guru / Operator','HP Guru / Operator','Google Maps','Catatan','Dibuat Pada'];
        $mapper = function ($row) {
            return [
                $row->kode_customer,
                $row->nama_customer,
                $row->no_wa,
                $row->alamat,
                optional($row->provinsi)->nama_provinsi,
                optional($row->kota)->nama_kota,
                optional($row->kecamatan)->nama_kecamatan,
                $row->npsn,
                $row->nama_kepala_sekolah,
                $row->no_wa_kepala_sekolah,
                $row->kode_zona,
                $row->klaster_area,
                $row->jumlah_siswa,
                $row->nama_operator,
                $row->no_wa_operator,
                $row->link_google_maps,
                $row->catatan,
                optional($row->created_at)?->format('Y-m-d H:i:s'),
            ];
        };
        $export = new GenericModelExport(Customer::class, $request, $columns, $headings, 'customers.xlsx', $mapper, ['provinsi','kota','kecamatan']);
        return Excel::download($export, 'customers.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $provinsis = Provinsi::orderBy('nama_provinsi')->get(['id', 'nama_provinsi', 'kode_propinsi']);
        $kotas = Kota::orderBy('nama_kota')->get(['id', 'nama_kota']);
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get(['id', 'nama_kecamatan']);

        return view('master.customer.create', compact('provinsis', 'kotas', 'kecamatans'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Samakan gaya: empty string -> null
        if ($request->kode_customer === '') {
            $request->merge(['kode_customer' => null]);
        }
        if ($request->no_wa === '') {
            $request->merge(['no_wa' => null]);
        }
        if ($request->alamat === '') {
            $request->merge(['alamat' => null]);
        }
        // Relasi: provinsi_id, kota_id & kecamatan_id
        if ($request->provinsi_id === '') {
            $request->merge(['provinsi_id' => null]);
        }
        if ($request->kota_id === '') {
            $request->merge(['kota_id' => null]);
        }
        if ($request->kecamatan_id === '') {
            $request->merge(['kecamatan_id' => null]);
        }

        $validator = Validator::make($request->all(), [
            'kode_customer' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if ($value !== null) {
                        $exists = Customer::withTrashed()
                            ->where('kode_customer', $value)
                            ->whereNull('deleted_at') // hanya cek yang belum di-soft delete
                            ->exists();
                        if ($exists) {
                            $fail('Kode customer sudah digunakan');
                        }
                    }
                }
            ],
            'nama_customer' => 'required|string|max:255',
            'no_wa' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+]+$/',
                function ($attribute, $value, $fail) {
                    $username = $this->normalizeWA($value);
                    if (!$username) {
                        $fail('Nomor WA sekolah wajib diisi');
                        return;
                    }

                    if ($this->usernameExists($username)) {
                        $fail('Nomor WA sekolah sudah digunakan sebagai username user lain');
                    }
                },
            ],

            'npsn'=>'required|string|max:255',
            'nama_kepala_sekolah'=>'required|string|max:255',
            'no_wa_kepala_sekolah'=>['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],


            'alamat' => 'nullable|string|max:1000',
            'provinsi_id' => 'nullable|integer|exists:provinsis,id',
            'kota_id' => 'nullable|integer|exists:kotas,id',
            'kecamatan_id' => 'nullable|integer|exists:kecamatans,id',
            ...$this->aturanDataPengiriman(),
        ], [
            ...$this->pesanDataPengiriman(),
            'nama_customer.required' => 'Nama customer wajib diisi',
            'kode_customer.max' => 'Kode customer maksimal 255 karakter',
            'no_wa.required' => 'Nomor WA sekolah wajib diisi untuk membuat akun sekolah',
            'no_wa.max' => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex' => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'alamat.max' => 'Alamat maksimal 1000 karakter',
            'provinsi_id.exists' => 'Provinsi tidak valid',
            'kota_id.exists' => 'Kota tidak valid',
            'kecamatan_id.exists' => 'Kecamatan tidak valid',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan customer. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            $username = $this->normalizeWA($request->no_wa);
            if ($this->usernameExists($username)) {
                throw new \RuntimeException('Nomor WA sekolah sudah digunakan sebagai username user lain.');
            }

            $data = [
                'kode_customer' => $request->kode_customer,
                'nama_customer' => $request->nama_customer,
                'no_wa'       => $username,
                'alamat'      => $request->alamat,
                'provinsi_id' => $request->provinsi_id,
                'kota_id'     => $request->kota_id,
                'kecamatan_id'=> $request->kecamatan_id,

                 'npsn'=>$request->npsn,
                'nama_kepala_sekolah'=>$request->nama_kepala_sekolah,
                'no_wa_kepala_sekolah'=>$request->no_wa_kepala_sekolah,

                ...$this->dataPengiriman($request),
            ];

            $customer = Customer::create($data);

            // Set penyedia_id: pakai penyedia user jika ada, jika tidak pakai input admin
            // $customer->penyedia_id = $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null);


            $customer->update([
                'penyedia_id'=>$request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);

            $user = User::create([
                'name' => $customer->nama_customer,
                'username' => $username,
                'email' => null,
                'password' => $username,
                'customer_id' => $customer->id,
            ]);

            $role = Role::firstOrCreate([
                'name' => 'sekolah',
                'guard_name' => 'web',
            ]);
            $user->assignRole($role);


            DB::commit();

            return redirect()->route('customers.index')
                ->with('success', 'Sekolah "' . $customer->nama_customer . '" berhasil ditambahkan. User sekolah dibuat dengan username dan password: ' . $username);
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan customer: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $customer = Customer::with(['provinsi', 'kota', 'kecamatan', 'creator', 'updater', 'deleter'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.customer.show', compact('customer'));
        } catch (\Exception $e) {
            return redirect()->route('customers.index')
                ->with('error', 'Customer tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Customer $customer)
    {
        $provinsis = Provinsi::orderBy('nama_provinsi')->get(['id', 'nama_provinsi', 'kode_propinsi']);
        $kotas = Kota::orderBy('nama_kota')->get(['id', 'nama_kota']);
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get(['id', 'nama_kecamatan']);
        return view('master.customer.edit', compact('customer', 'provinsis', 'kotas', 'kecamatans'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Customer $customer)
    {
        // Empty string -> null
        foreach (['kode_customer', 'no_wa', 'alamat', 'provinsi_id', 'kota_id', 'kecamatan_id'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'kode_customer' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($customer) {
                    if ($value !== null) {
                        $exists = Customer::withTrashed()
                            ->where('kode_customer', $value)
                            ->whereNull('deleted_at')
                            ->where('id', '!=', $customer->id)
                            ->exists();
                        if ($exists) {
                            $fail('Kode customer sudah digunakan');
                        }
                    }
                }
            ],
            'nama_customer' => 'required|string|max:255',
            'no_wa'       => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'alamat'      => 'nullable|string|max:1000',
            'provinsi_id'    => 'nullable|integer|exists:provinsis,id',
            'kota_id'        => 'nullable|integer|exists:kotas,id',
            'kecamatan_id'   => 'nullable|integer|exists:kecamatans,id',
            
            'npsn'=>'required|string|max:255',
            'nama_kepala_sekolah'=>'required|string|max:255',
            'no_wa_kepala_sekolah'=>['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],

            ...$this->aturanDataPengiriman(),
        ], [
            ...$this->pesanDataPengiriman(),
            'nama_customer.required' => 'Nama customer wajib diisi',
            'kode_customer.max'      => 'Kode customer maksimal 255 karakter',
            'no_wa.max'            => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex'          => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'alamat.max'           => 'Alamat maksimal 1000 karakter',
            'provinsi_id.exists'   => 'Provinsi tidak valid',
            'kota_id.exists'       => 'Kota tidak valid',
            'kecamatan_id.exists'  => 'Kecamatan tidak valid',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui customer. Periksa kembali data yang diinputkan.');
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
                'kode_customer' => $request->kode_customer,
                'nama_customer' => $request->nama_customer,
                'no_wa'       => $normalizeWA($request->no_wa),
                'alamat'      => $request->alamat,
                'provinsi_id'    => $request->provinsi_id,
                'kota_id'        => $request->kota_id,
                'kecamatan_id'   => $request->kecamatan_id,

                'npsn'=>$request->npsn,
                'nama_kepala_sekolah'=>$request->nama_kepala_sekolah,
                'no_wa_kepala_sekolah'=>$request->no_wa_kepala_sekolah,

                ...$this->dataPengiriman($request),
            ];

            $customer->update($payload);

            DB::commit();

            return redirect()->route('customers.index')
                ->with('success', 'Customer "' . $customer->nama_customer . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui customer: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($id);
            $namaCustomer = $customer->nama_customer;
            $customer->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Customer "' . $namaCustomer . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus customer',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific customer.
     */
    public function audits(string $id)
    {
        try {
            $customer = Customer::findOrFail($id);
            $audits = $customer->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

            $customer = Customer::withTrashed()->findOrFail($id);
            $customer->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Customer berhasil dipulihkan',
                'data' => $customer
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan customer',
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

            $customer = Customer::withTrashed()->findOrFail($id);
            $customer->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Customer berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus customer permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
