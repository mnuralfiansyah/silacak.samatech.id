<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PenerimaanAntarGudang;
use App\Models\PenerimaanAntarGudangBarang;
use App\Models\PengeluaranAntarGudang;
use App\Models\Barang;
use App\Models\Gudang;
use App\Models\StokBarang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class PenerimaanAntarGudangController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.penerimaan_antar_gudangs')->only(['index', 'show']);
        $this->middleware('permission:create.penerimaan_antar_gudangs')->only(['create', 'store']);
        $this->middleware('permission:edit.penerimaan_antar_gudangs')->only(['edit', 'update']);
        $this->middleware('permission:delete.penerimaan_antar_gudangs')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);
        $q = PenerimaanAntarGudang::with(['gudangAsal:id,nama_gudang', 'gudangTujuan:id,nama_gudang']);
        if ($request->filled('search')) {
            $s = trim($request->string('search'));
            $q->where(function ($w) use ($s) {
                $w->where('nomor', 'like', "%{$s}%");
            });
        }
        if ($request->filled('date_from')) $q->whereDate('tanggal', '>=', $request->date_from);
        if ($request->filled('date_to')) $q->whereDate('tanggal', '<=', $request->date_to);
        if ($request->has('is_verified') && $request->is_verified !== '') $q->where('is_verified', (bool)$request->boolean('is_verified'));
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowed = ['nomor', 'tanggal', 'created_at'];
        if (!in_array($sortBy, $allowed, true)) $sortBy = 'created_at';
        $q->orderBy($sortBy, $sortOrder);
        $penerimaan_antar_gudangs = $q->paginate($perPage)->withQueryString();
        return view('pindah_antar_gudang.penerimaan_antar_gudang.index', compact('penerimaan_antar_gudangs'));
    }

    public function create(Request $request)
    {
        $barangs = Barang::orderBy('nama_barang')->get(['id', 'nama_barang', 'satuan']);
        $gudangs = Gudang::orderBy('nama_gudang')->get(['id', 'nama_gudang']);
        $readyPengeluarans = PengeluaranAntarGudang::query()
            ->where('is_verified', true)
            ->where(function ($q) { $q->whereNull('is_terima')->orWhere('is_terima', false); })
            ->orderBy('tanggal', 'desc')->orderBy('id', 'desc')
            ->limit(100)
            ->get(['id','nomor','tanggal','gudang_asal_id','gudang_tujuan_id']);
        // Agar kompatibel dengan template hasil clone dari Outbound (yang refer ke $customers dan $customerOrder)
        $customers = collect();
        $customerOrder = null;
        return view('pindah_antar_gudang.penerimaan_antar_gudang.create', compact('barangs', 'gudangs', 'customers', 'customerOrder','readyPengeluarans'));
    }

    public function store(Request $request)
    {
        foreach (['catatan'] as $f) if ($request->$f === '') $request->merge([$f => null]);
        $validator = Validator::make($request->all(), [
            'nomor' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('penerimaan_antar_gudangs', 'nomor')],
            'tanggal' => 'required|date',
            'pengeluaran_antar_gudang_id' => 'required|integer|exists:pengeluaran_antar_gudangs,id',
        ], [
            'tanggal.required' => 'Tanggal wajib diisi',
            'pengeluaran_antar_gudang_id.required' => 'Pengeluaran wajib dipilih',
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal menambahkan Penerimaan Antar Gudang.',
                    'errors' => $validator->errors(),
                ], 422);
            }
            return back()->withErrors($validator)->withInput()->with('error', 'Gagal menambahkan Penerimaan Antar Gudang.');
        }

        $nomor = $request->nomor ?: $this->generateNomor('TF-IN');
        // cari pengeluaran yang valid (verified & belum diterima)
        $pengeluaran = PengeluaranAntarGudang::with(['barangs.children','barangs.barang:id,satuan'])
            ->where('id', $request->pengeluaran_antar_gudang_id)
            ->where('is_verified', true)
            ->where(function($q){ $q->whereNull('is_terima')->orWhere('is_terima', false); })
            ->first();
        if (!$pengeluaran) return back()->withInput()->with('error', 'Pengeluaran tidak valid, belum diverifikasi, atau sudah diterima.');

        // Ambil items dari input (qty terima per barang)
        $inputItems = $request->input('items', []);
        $cleanItems = [];
        foreach ($inputItems as $it) {
            $bid = (int)($it['barang_id'] ?? 0);
            $qty = (int)($it['qty'] ?? 0);
            if ($bid <= 0) continue;
            if (!isset($cleanItems[$bid])) $cleanItems[$bid] = 0;
            $cleanItems[$bid] += max(0, $qty);
        }
        if (empty($cleanItems)) return back()->withInput()->with('error', 'Tidak ada item dengan Qty Terima > 0.');

        try {
            DB::beginTransaction();
            $out = PenerimaanAntarGudang::create([
                'nomor' => $nomor,
                'tanggal' => $request->tanggal,
                'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
                'pengeluaran_antar_gudang_id' => $pengeluaran->id,
                'gudang_asal_id' => $pengeluaran->gudang_asal_id,
                'gudang_tujuan_id' => $pengeluaran->gudang_tujuan_id,
                'catatan' => $request->catatan,
                'created_by' => Auth::id(),
                'last_updated_by' => Auth::id(),
            ]);

            // Map roots by barang_id, lalu buat items sesuai qty terima
            $roots = $pengeluaran->barangs->whereNull('parent_id')->values();
            $rootMap = [];
            foreach ($roots as $root) { $rootMap[(int)$root->barang_id] = $root; }
            foreach ($cleanItems as $barangId => $qtyTerima) {
                if (!isset($rootMap[$barangId])) throw new \Exception('Barang tidak sesuai dengan pengeluaran.');
                $root = $rootMap[$barangId];
                $children = $root->children ?? collect();
                $parent = $out->barangs()->create([
                    'barang_id' => $root->barang_id,
                    'barang_varian_id' => null,
                    'qty' => (int)$qtyTerima,
                    'satuan' => $root->satuan ?? optional($root->barang)->satuan,
                    'harga' => (int)($root->harga ?? 0),
                    'parent_id' => null,
                ]);
                if ($children && $children->count() > 0) {
                    $sumAsal = (int)$children->sum('qty');
                    $left = (int)$qtyTerima;
                    $idx = 0; $n = $children->count();
                    foreach ($children as $ch) {
                        $qtyChild = $idx < ($n - 1)
                            ? (int) floor($qtyTerima * ((int)$ch->qty / max(1, $sumAsal)))
                            : $left;
                        $left -= $qtyChild;
                        $out->barangs()->create([
                            'barang_id' => $root->barang_id,
                            'barang_varian_id' => $ch->barang_varian_id ?? null,
                            'qty' => max(0, (int)$qtyChild),
                            'satuan' => $ch->satuan ?? $root->satuan ?? optional($root->barang)->satuan,
                            'harga' => (int)($ch->harga ?? 0),
                            'parent_id' => $parent->id,
                        ]);
                        $idx++;
                    }
                }
            }

            // Upload images (optional)
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if (!$file || !$file->isValid()) continue;
                    $path = $file->store('media/penerimaan_antar_gudangs', 'public');
                    $out->media()->create([
                        'collection'    => 'penerimaan_antar_gudang_images',
                        'disk'          => 'public',
                        'path'          => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type'     => $file->getClientMimeType(),
                        'size'          => $file->getSize(),
                    ]);
                }
            }

            DB::commit();
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Penerimaan Antar Gudang "' . $out->nomor . '" berhasil dibuat.',
                    'redirect' => route('penerimaan_antar_gudangs.index'),
                    'data' => ['id' => $out->id, 'nomor' => $out->nomor]
                ], 201);
            }
            return redirect()->route('penerimaan_antar_gudangs.index')->with('success', 'Penerimaan Antar Gudang "' . $out->nomor . '" berhasil dibuat.');
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal menambahkan Penerimaan Antar Gudang: ' . $e->getMessage(),
                ], 500);
            }
            return back()->withInput()->with('error', 'Gagal menambahkan Penerimaan Antar Gudang: ' . $e->getMessage());
        }
    }

    public function show(string $id)
    {
        $out = PenerimaanAntarGudang::with([
            'gudangAsal',
            'gudangTujuan',
            'barangs.barang',
            'barangs.varianBarang',
            'barangs.children.varianBarang',
            'creator',
            'updater',
            'deleter',
            'images'
        ])->findOrFail($id);
        return view('pindah_antar_gudang.penerimaan_antar_gudang.show', ['out' => $out]);
    }

    public function edit(string $id)
    {
        $out = PenerimaanAntarGudang::with(['pengeluaran', 'gudangAsal:id,nama_gudang', 'gudangTujuan:id,nama_gudang', 'barangs' => function ($q) {
            $q->with(['barang:id,kode_barang,nama_barang,satuan', 'varianBarang:id,barang_id,nama_varian,barcode_varian', 'children.varianBarang:id,barang_id,nama_varian,barcode_varian'])->orderBy('id');
        }])->findOrFail($id);

        $prefillItems = [];
        $idx = 0;
        $roots = $out->barangs->whereNull('parent_id')->values();
        foreach ($roots as $root) {
            $barang = $root->barang;
            $children = $root->children;
            if ($children && $children->count() > 0) {
                $parent = ['barang_id' => $root->barang_id, 'barang_varian_id' => null, 'satuan' => $root->satuan ?: optional($barang)->satuan ?: '-', 'qty' => 0, 'varian' => [], '__meta' => ['barang_nama' => optional($barang)->nama_barang ?? '-', 'kode' => optional($barang)->kode_barang ?? '-', 'satuan' => optional($barang)->satuan ?? ($root->satuan ?? '-'), 'has_variants' => 1,], '__meta_var' => [],];
                $chIdx = 0;
                foreach ($children as $ch) {
                    $var = $ch->varianBarang;
                    $parent['varian'][$chIdx] = ['barang_id' => $root->barang_id, 'barang_varian_id' => $ch->barang_varian_id, 'satuan' => $ch->satuan ?: optional($barang)->satuan ?: '-', 'qty' => (int)$ch->qty];
                    $parent['__meta_var'][$chIdx] = ['barcode' => optional($var)->barcode_varian ?? '-', 'label' => optional($var)->nama_varian ?? '-'];
                    $chIdx++;
                }
                $prefillItems[$idx] = $parent;
                $idx++;
            } else {
                $prefillItems[$idx] = ['barang_id' => $root->barang_id, 'barang_varian_id' => null, 'satuan' => $root->satuan ?: optional($barang)->satuan ?: '-', 'qty' => (int)$root->qty, '__meta' => ['barang_nama' => optional($barang)->nama_barang ?? '-', 'kode' => optional($barang)->kode_barang ?? '-', 'satuan' => optional($barang)->satuan ?? ($root->satuan ?? '-'), 'has_variants' => 0,],];
                $idx++;
            }
        }

        $barangs = Barang::orderBy('nama_barang')->get(['id', 'nama_barang', 'satuan']);
        $gudangs = Gudang::orderBy('nama_gudang')->get(['id', 'nama_gudang']);
        $readyPengeluarans = PengeluaranAntarGudang::query()
            ->where('is_verified', true)
            ->where(function ($q) { $q->whereNull('is_terima')->orWhere('is_terima', false); })
            ->orderBy('tanggal', 'desc')->orderBy('id', 'desc')
            ->limit(100)
            ->get(['id','nomor','tanggal','gudang_asal_id','gudang_tujuan_id']);
        // pastikan pengeluaran yang saat ini terhubung tetap muncul di dropdown
        if ($out->pengeluaran && !$readyPengeluarans->contains('id', $out->pengeluaran->id)) {
            $readyPengeluarans->push($out->pengeluaran);
        }
        return view('pindah_antar_gudang.penerimaan_antar_gudang.edit', ['out' => $out, 'barangs' => $barangs, 'gudangs' => $gudangs, 'prefillItems' => $prefillItems, 'readyPengeluarans' => $readyPengeluarans]);
    }

    public function update(Request $request, string $id)
    {
        foreach (['catatan'] as $f) if ($request->$f === '') $request->merge([$f => null]);
        $out = PenerimaanAntarGudang::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'nomor' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('penerimaan_antar_gudangs', 'nomor')->ignore($out->id)],
            'tanggal' => 'required|date',
            'pengeluaran_antar_gudang_id' => 'required|integer|exists:pengeluaran_antar_gudangs,id',
        ], [
            'tanggal.required' => 'Tanggal wajib diisi',
            'pengeluaran_antar_gudang_id.required' => 'Pengeluaran wajib dipilih',
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal mengubah Penerimaan Antar Gudang.',
                    'errors' => $validator->errors(),
                ], 422);
            }
            return back()->withErrors($validator)->withInput()->with('error', 'Gagal mengubah Penerimaan Antar Gudang.');
        }

        $nomor = $request->nomor ?: $out->nomor ?: $this->generateNomor('TF-IN');
        // cari pengeluaran valid
        $pengeluaran = PengeluaranAntarGudang::with(['barangs.children','barangs.barang:id,satuan'])
            ->where('id', $request->pengeluaran_antar_gudang_id)
            ->where('is_verified', true)
            ->where(function($q){ $q->whereNull('is_terima')->orWhere('is_terima', false); })
            ->first();
        if (!$pengeluaran) return back()->withInput()->with('error', 'Pengeluaran tidak valid, belum diverifikasi, atau sudah diterima.');

        // Ambil items dari input (qty terima per barang)
        $inputItems = $request->input('items', []);
        $cleanItems = [];
        foreach ($inputItems as $it) {
            $bid = (int)($it['barang_id'] ?? 0);
            $qty = (int)($it['qty'] ?? 0);
            if ($bid <= 0) continue;
            if (!isset($cleanItems[$bid])) $cleanItems[$bid] = 0;
            $cleanItems[$bid] += max(0, $qty);
        }
        if (empty($cleanItems)) return back()->withInput()->with('error', 'Tidak ada item dengan Qty Terima > 0.');

        try {
            DB::beginTransaction();
            $out->update([
                'nomor' => $nomor,
                'tanggal' => $request->tanggal,
                'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
                'pengeluaran_antar_gudang_id' => $pengeluaran->id,
                'gudang_asal_id' => $pengeluaran->gudang_asal_id,
                'gudang_tujuan_id' => $pengeluaran->gudang_tujuan_id,
                'catatan' => $request->catatan,
                'last_updated_by' => Auth::id(),
            ]);

            // replace items berdasarkan qty terima
            $out->barangs()->delete();
            $roots = $pengeluaran->barangs->whereNull('parent_id')->values();
            $rootMap = [];
            foreach ($roots as $root) { $rootMap[(int)$root->barang_id] = $root; }
            foreach ($cleanItems as $barangId => $qtyTerima) {
                if (!isset($rootMap[$barangId])) throw new \Exception('Barang tidak sesuai dengan pengeluaran.');
                $root = $rootMap[$barangId];
                $children = $root->children ?? collect();
                $parent = $out->barangs()->create([
                    'barang_id' => $root->barang_id,
                    'barang_varian_id' => null,
                    'qty' => (int)$qtyTerima,
                    'satuan' => $root->satuan ?? optional($root->barang)->satuan,
                    'harga' => (int)($root->harga ?? 0),
                    'parent_id' => null,
                ]);
                if ($children && $children->count() > 0) {
                    $sumAsal = (int)$children->sum('qty');
                    $left = (int)$qtyTerima;
                    $idx = 0; $n = $children->count();
                    foreach ($children as $ch) {
                        $qtyChild = $idx < ($n - 1)
                            ? (int) floor($qtyTerima * ((int)$ch->qty / max(1, $sumAsal)))
                            : $left;
                        $left -= $qtyChild;
                        $out->barangs()->create([
                            'barang_id' => $root->barang_id,
                            'barang_varian_id' => $ch->barang_varian_id ?? null,
                            'qty' => max(0, (int)$qtyChild),
                            'satuan' => $ch->satuan ?? $root->satuan ?? optional($root->barang)->satuan,
                            'harga' => (int)($ch->harga ?? 0),
                            'parent_id' => $parent->id,
                        ]);
                        $idx++;
                    }
                }
            }

            DB::commit();
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Penerimaan Antar Gudang "' . ($out->nomor ?? $out->id) . '" berhasil diubah.',
                    'redirect' => route('penerimaan_antar_gudangs.index'),
                    'data' => ['id' => $out->id, 'nomor' => $out->nomor]
                ]);
            }
            return redirect()->route('penerimaan_antar_gudangs.index')->with('success', 'Penerimaan Antar Gudang "' . $out->nomor . '" berhasil diubah.');
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal mengubah Penerimaan Antar Gudang: ' . $e->getMessage(),
                ], 500);
            }
            return back()->withInput()->with('error', 'Gagal mengubah Penerimaan Antar Gudang: ' . $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();
            $model = PenerimaanAntarGudang::findOrFail($id);
            if ($model->is_verified) return response()->json(['success' => false, 'message' => 'Tidak bisa menghapus dokumen yang sudah diverifikasi.'], 422);
            $nomor = $model->nomor ?? $model->id;
            $model->barangs()->delete();
            $model->delete();
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Penerimaan Antar Gudang "' . $nomor . '" berhasil dihapus']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menghapus', 'error' => $e->getMessage()], 500);
        }
    }

    public function verify(Request $request, string $id)
    {
        try {
            $out = PenerimaanAntarGudang::with(['barangs.children', 'barangs.barang:id,nama_barang,satuan'])->findOrFail($id);
            if ($out->is_verified) return response()->json(['ok' => false, 'message' => 'Sudah diverifikasi.'], 422);
            DB::beginTransaction();
            // validasi pengeluaran terkait masih belum diterima
            if ($out->pengeluaran_antar_gudang_id) {
                $pengeluaran = PengeluaranAntarGudang::find($out->pengeluaran_antar_gudang_id);
                if (!$pengeluaran || (bool)($pengeluaran->is_terima ?? false) === true) {
                    return response()->json(['ok' => false, 'message' => 'Pengeluaran terkait sudah diterima atau tidak ditemukan.'], 422);
                }
            }
            $this->logStokForPenerimaan($out, +1, 'VERIFY TF IN ' . ($out->nomor ?? $out->id));
            $out->is_verified = true;
            $out->verified_by = Auth::id();
            $out->verified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $out->unverified_at = null;
            $out->unverified_by = null;
            $out->unverified_reason = null;
            $out->save();
            if ($out->pengeluaran_antar_gudang_id) {
                PengeluaranAntarGudang::where('id', $out->pengeluaran_antar_gudang_id)->update(['is_terima' => true]);
            }
            DB::commit();
            return response()->json(['ok' => true, 'message' => 'Berhasil diverifikasi.', 'data' => ['is_verified' => (bool)$out->is_verified]]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Gagal verifikasi: ' . $e->getMessage()], 500);
        }
    }

    public function unverify(Request $request, string $id)
    {
        try {
            $out = PenerimaanAntarGudang::with(['barangs.children', 'barangs.barang:id,nama_barang,satuan'])->findOrFail($id);
            if (!$out->is_verified) return response()->json(['ok' => false, 'message' => 'Belum diverifikasi.'], 422);
            if ($out->is_selesai) return response()->json(['ok' => false, 'message' => 'Sudah selesai.'], 422);
            $v = Validator::make($request->all(), ['reason' => 'nullable|string|max:2000']);
            if ($v->fails()) return response()->json(['ok' => false, 'message' => 'Validasi gagal.', 'errors' => $v->errors()], 422);
            DB::beginTransaction();
            $reason = trim((string)($request->reason ?? ''));
            $label = 'UNVERIFY TF IN ' . ($out->nomor ?? $out->id) . ($reason ? (' - ' . $reason) : '');
            $this->logStokForPenerimaan($out, -1, $label);
            $out->is_verified = false;
            $out->unverified_by = Auth::id();
            $out->unverified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $out->unverified_reason = $reason ?: null;
            $out->verified_by = null;
            $out->verified_at = null;
            $out->save();
            if ($out->pengeluaran_antar_gudang_id) {
                PengeluaranAntarGudang::where('id', $out->pengeluaran_antar_gudang_id)->update(['is_terima' => false]);
            }
            DB::commit();
            return response()->json(['ok' => true, 'message' => 'Verifikasi dibatalkan.', 'data' => ['is_verified' => (bool)$out->is_verified]]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Gagal batalkan verifikasi: ' . $e->getMessage()], 500);
        }
    }

    private function logStokForPenerimaan(PenerimaanAntarGudang $out, int $sign, string $note = null): void
    {
        // Penerimaan menambah stok di gudang tujuan
        $gudangId = $out->gudang_tujuan_id;
        $creator = Auth::id();
        $roots = $out->barangs()->whereNull('parent_id')->with(['children', 'barang:id,satuan'])->get();
        foreach ($roots as $parent) {
            $children = $parent->children;
            $hasChildren = $children && $children->count() > 0;
            $qtyParent = (int)$parent->qty;
            if ($hasChildren) $qtyParent = (int)$children->sum('qty');
            StokBarang::create([
                'barang_id' => $parent->barang_id,
                'barang_varian_id' => null,
                'gudang_asal_id' => $gudangId,
                'qty' => $sign * $qtyParent,
                'satuan' => $parent->satuan ?? optional($parent->barang)->satuan,
                'keterangan' => $note,
                'ref_model' => \App\Models\PenerimaanAntarGudangBarang::class,
                'ref_id' => $parent->id,
                'created_by' => $creator,
                'last_updated_by' => $creator,
            ]);
            if ($hasChildren) {
                foreach ($children as $ch) {
                    StokBarang::create([
                        'barang_id' => $parent->barang_id,
                        'barang_varian_id' => $ch->barang_varian_id,
                        'gudang_asal_id' => $gudangId,
                        'qty' => $sign * (int)$ch->qty,
                        'satuan' => $ch->satuan ?? $parent->satuan ?? optional($parent->barang)->satuan,
                        'keterangan' => $note,
                        'ref_model' => \App\Models\PenerimaanAntarGudangBarang::class,
                        'ref_id' => $ch->id,
                        'created_by' => $creator,
                        'last_updated_by' => $creator,
                    ]);
                }
            }
        }
    }

    private function generateNomor(string $prefix = 'TF-IN'): string
    {
        $prefix = $prefix . '-' . now()->format('Ymd') . '-';
        $last = PenerimaanAntarGudang::withTrashed()->where('nomor', 'like', $prefix . '%')->orderBy('nomor', 'desc')->value('nomor');
        $seq = 1;
        if ($last && preg_match('/-(\d{4})$/', $last, $m)) $seq = (int)$m[1] + 1;
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    private function normalizeItems(array $raw): array
    {
        $parents = [];
        $childrenByParent = [];
        foreach ($raw as $it) {
            $barangId = (int)($it['barang_id'] ?? 0);
            $qtyParent = (int)($it['qty'] ?? 0);
            $satuan = $it['satuan'] ?? null;
            $harga = (int)($it['harga'] ?? 0);
            if ($barangId <= 0) continue;
            $hasChildren = !empty($it['varian']) && is_array($it['varian']);
            if ($hasChildren) {
                foreach ($it['varian'] as $ch) {
                    $cVarianId = $ch['barang_varian_id'] ?? null;
                    $cQty = (int)($ch['qty'] ?? 0);
                    $cSatuan = $ch['satuan'] ?? null;
                    $cHarga = (int)($ch['harga'] ?? 0);
                    if ($cQty <= 0) continue;
                    $childrenByParent[$barangId] = $childrenByParent[$barangId] ?? [];
                    $found = false;
                    foreach ($childrenByParent[$barangId] as &$ex) {
                        if (($ex['barang_varian_id'] ?? null) == $cVarianId) {
                            $ex['qty'] += $cQty;
                            $found = true;
                            break;
                        }
                    }
                    unset($ex);
                    if (!$found) $childrenByParent[$barangId][] = ['barang_varian_id' => $cVarianId, 'qty' => $cQty, 'satuan' => $cSatuan, 'harga' => $cHarga];
                }
                $sum = array_sum(array_map(fn($x) => (int)$x['qty'], $childrenByParent[$barangId] ?? []));
                if ($sum > 0) $parents[$barangId] = ['barang_id' => $barangId, 'qty' => $sum, 'satuan' => $satuan, 'harga' => $harga];
            } else {
                if ($qtyParent <= 0) continue;
                if (!isset($parents[$barangId])) $parents[$barangId] = ['barang_id' => $barangId, 'qty' => $qtyParent, 'satuan' => $satuan, 'harga' => $harga];
                else $parents[$barangId]['qty'] += $qtyParent;
            }
        }
        $parents = array_values(array_filter($parents, fn($p) => (int)$p['qty'] > 0));
        foreach ($childrenByParent as $k => $arr) $childrenByParent[$k] = array_values($arr);
        return [$parents, $childrenByParent];
    }

    public function printPdf(string $id)
    {
        $out = PenerimaanAntarGudang::with(['gudangAsal', 'gudangTujuan', 'barangs.barang', 'barangs.children.varianBarang', 'images'])->findOrFail($id);
        $filename = 'TF-IN-' . ($out->nomor ?: $out->id) . '.pdf';
        $pdf = Pdf::loadView('pindah_antar_gudang.penerimaan_antar_gudang.pdf', ['out' => $out])
            ->setPaper('A4', 'portrait')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);
        return $pdf->stream($filename);
    }

    // AJAX: ambil items dari pengeluaran untuk prefill tabel
    public function ajaxPengeluaranItems(Request $request)
    {
        $id = (int)$request->get('id');
        if ($id <= 0) return response()->json(['ok' => false, 'message' => 'ID tidak valid'], 422);
        $pg = \App\Models\PengeluaranAntarGudang::with(['barangs.children', 'barangs.barang:id,kode_barang,nama_barang,satuan'])
            ->where('id', $id)
            ->where('is_verified', true)
            ->first();
        if (!$pg) return response()->json(['ok' => false, 'message' => 'Pengeluaran tidak ditemukan / belum diverifikasi'], 404);
        if (boolval($pg->is_terima ?? false)) return response()->json(['ok' => false, 'message' => 'Pengeluaran sudah diterima'], 422);
        $items = [];
        $roots = $pg->barangs->whereNull('parent_id')->values();
        foreach ($roots as $root) {
            $children = $root->children ?? collect();
            $qtyAsal = $children && $children->count() > 0 ? (int)$children->sum('qty') : (int)$root->qty;
            $barang = $root->barang;
            $items[] = [
                'barang_id' => (int)$root->barang_id,
                'kode_barang' => optional($barang)->kode_barang ?? '-',
                'nama_barang' => optional($barang)->nama_barang ?? '-',
                'satuan' => $root->satuan ?? optional($barang)->satuan ?? '-',
                'qty_asal' => (int)$qtyAsal,
            ];
        }
        return response()->json([
            'ok' => true,
            'data' => [
                'items' => $items,
                'gudang_asal_id' => $pg->gudang_asal_id,
                'gudang_tujuan_id' => $pg->gudang_tujuan_id,
            ],
        ]);
    }
}
