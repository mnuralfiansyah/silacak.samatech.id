<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\SatuanBarang;
use App\Support\SatuanBarangLama;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SatuanBarangController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.satuan_barangs')->only('index');
        $this->middleware('permission:create.satuan_barangs')->only(['create', 'store']);
        $this->middleware('permission:edit.satuan_barangs')->only(['edit', 'update']);
        $this->middleware('permission:delete.satuan_barangs')->only('destroy');
    }

    public function index(Request $request)
    {
        SatuanBarangLama::sinkronkan();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50,100'],
        ]);
        $satuan_barangs = SatuanBarang::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('nama_satuan', 'like', "%{$search}%"))
            ->orderBy('nama_satuan')->paginate($filters['per_page'] ?? 10)->withQueryString();

        return view('master.satuan_barang.index', compact('satuan_barangs'));
    }

    public function create()
    {
        return view('master.satuan_barang.create');
    }

    public function store(Request $request)
    {
        SatuanBarang::create($this->validated($request));

        return redirect()->route('satuan_barangs.index')->with('success', 'Satuan barang berhasil ditambahkan.');
    }

    public function edit(SatuanBarang $satuan_barang)
    {
        return view('master.satuan_barang.edit', compact('satuan_barang'));
    }

    public function update(Request $request, SatuanBarang $satuan_barang)
    {
        $data = $this->validated($request, $satuan_barang);
        if ($data['nama_satuan'] !== $satuan_barang->nama_satuan && $satuan_barang->digunakan()) {
            return back()->withInput()->withErrors(['nama_satuan' => 'Satuan sudah digunakan barang atau transaksi. Nama tidak dapat diubah.']);
        }
        $satuan_barang->update($data);

        return redirect()->route('satuan_barangs.index')->with('success', 'Satuan barang berhasil diperbarui.');
    }

    public function destroy(SatuanBarang $satuan_barang)
    {
        if ($satuan_barang->digunakan()) {
            return back()->with('error', 'Satuan sudah digunakan barang atau transaksi dan tidak dapat dihapus.');
        }
        $satuan_barang->delete();

        return redirect()->route('satuan_barangs.index')->with('success', 'Satuan barang berhasil dihapus.');
    }

    private function validated(Request $request, ?SatuanBarang $satuan = null): array
    {
        return $request->validate([
            'nama_satuan' => ['required', 'string', 'max:50', Rule::unique('satuan_barangs', 'nama_satuan')->ignore($satuan)],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_satuan.required' => 'Nama satuan wajib diisi.',
            'nama_satuan.unique' => 'Nama satuan sudah terdaftar.',
        ]);
    }
}
