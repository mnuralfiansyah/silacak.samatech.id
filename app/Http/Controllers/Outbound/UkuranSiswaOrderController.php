<?php

namespace App\Http\Controllers\Outbound;

use App\Http\Controllers\Controller;
use App\Imports\OrderSekolah\ImportOrderSekolah;
use App\Models\Barang;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderSiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Edit ukuran siswa (baju, celana, rok, sepatu) di Data Siswa sebuah order sekolah.
 *
 * Dipakai untuk membetulkan ukuran setelah import, misalnya ukuran dummy yang baru dikonfirmasi
 * sekolah. Qty barang berukuran di order ikut disesuaikan per perubahan: siswa pindah dari
 * CELANA UK. 4 ke CELANA UK. 9 berarti qty UK. 4 berkurang 1 dan UK. 9 bertambah 1. Qty yang
 * diubah manual lewat Edit Order tidak ditimpa, karena yang diterapkan hanya selisihnya.
 *
 * Sama seperti Ubah order: hanya selama order belum diverifikasi.
 */
class UkuranSiswaOrderController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:edit.customer_orders');
    }

    public function edit(Request $request, string $id)
    {
        $co = $this->order($request, $id);
        if ($co->is_verified) {
            return redirect()->route('customer_orders.show', $co->id)->with('error', $this->pesanTerverifikasi());
        }

        return view('outbound.customer_orders.ukuran_siswa', [
            'co' => $co,
            'jenis' => $this->jenisUkuran($request),
            'siswa' => $this->siswaOrder($co),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $co = $this->order($request, $id);
        if ($co->is_verified) {
            return redirect()->route('customer_orders.show', $co->id)->with('error', $this->pesanTerverifikasi());
        }

        $jenis = $this->jenisUkuran($request);
        $isian = $request->input('ukuran', []);
        if (! is_array($isian)) {
            $isian = [];
        }

        try {
            $hasil = DB::transaction(function () use ($co, $jenis, $isian) {
                $pivots = CustomerOrderSiswa::query()->where('customer_order_id', $co->id)->lockForUpdate()->get()->keyBy('id');
                $selisih = [];
                $kesalahan = [];
                $jumlahUbah = 0;

                foreach ($isian as $pivotId => $nilai) {
                    $pivot = $pivots->get((int) $pivotId);
                    if (! $pivot || ! is_array($nilai)) {
                        continue;
                    }
                    foreach ($jenis as $u) {
                        if (! array_key_exists($u['jenis'], $nilai)) {
                            continue;
                        }
                        $lama = ImportOrderSekolah::ukuran($pivot->{$u['pivot']});
                        $baru = ImportOrderSekolah::ukuran($nilai[$u['jenis']]);
                        if ($baru === $lama) {
                            continue;
                        }
                        if ($baru !== null && ! array_key_exists($baru, $u['ukuran'])) {
                            $kesalahan[] = $u['judul'] . ' "' . $baru . '" tidak ada di master barang.';

                            continue;
                        }
                        if ($baru !== null && $u['ukuran'][$baru] === null) {
                            $kesalahan[] = $u['judul'] . ' ' . $baru . ' cocok ke lebih dari satu barang di master. Rapikan master barangnya.';

                            continue;
                        }

                        if ($lama !== null && ($barangLama = $u['ukuran'][$lama] ?? null)) {
                            $selisih[$barangLama] = ($selisih[$barangLama] ?? 0) - 1;
                        }
                        if ($baru !== null) {
                            $selisih[$u['ukuran'][$baru]] = ($selisih[$u['ukuran'][$baru]] ?? 0) + 1;
                        }
                        $pivot->{$u['pivot']} = $baru;
                        $jumlahUbah++;
                    }
                }

                if ($kesalahan) {
                    throw new RuntimeException(implode(' ', array_unique($kesalahan)));
                }

                foreach ($pivots as $pivot) {
                    if ($pivot->isDirty()) {
                        $pivot->save();
                    }
                }

                $peringatan = $this->terapkanSelisih($co, $selisih);

                if ($jumlahUbah > 0) {
                    $co->update([
                        'jumlah_qty' => (int) $co->barangs()->whereNull('parent_id')->sum('qty'),
                        // Isi order berubah: verifikasi sekolah perlu diulang, sama seperti Ubah order.
                        'is_verified_sekolah' => false,
                        'verified_sekolah_at' => null,
                        'verified_sekolah_by' => null,
                        'catatan_verifikasi_sekolah' => null,
                    ]);
                }

                return [$jumlahUbah, $peringatan];
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', 'Tidak ada yang disimpan: ' . $e->getMessage());
        }

        [$jumlahUbah, $peringatan] = $hasil;
        $kembali = redirect()->route('customer_orders.show', $co->id);
        if ($jumlahUbah === 0) {
            return $kembali->with('success', 'Tidak ada ukuran yang berubah.');
        }

        $kembali->with('success', $jumlahUbah . ' ukuran siswa diperbarui; qty barang berukuran di order ikut disesuaikan.');

        return $peringatan ? $kembali->with('warning', implode(' ', $peringatan)) : $kembali;
    }

    /**
     * Terapkan selisih qty ke baris barang order. Baris yang qty-nya jadi 0 dihapus, barang yang
     * belum ada di order ditambahkan dengan satuan dan harga dari master.
     *
     * @param  array<int, int>  $selisih  barang id => tambah/kurang
     * @return list<string> peringatan
     */
    private function terapkanSelisih(CustomerOrder $co, array $selisih): array
    {
        $peringatan = [];
        foreach ($selisih as $barangId => $n) {
            if ($n === 0) {
                continue;
            }

            $baris = $co->barangs()->whereNull('parent_id')->where('barang_id', $barangId)->lockForUpdate()->first();
            if ($baris && $baris->varian()->exists()) {
                throw new RuntimeException('Barang ' . ($baris->barang->nama_barang ?? '#' . $barangId) . ' di order ini memakai varian; ubah qty-nya lewat Ubah order.');
            }

            $qtyBaru = (int) ($baris->qty ?? 0) + $n;
            if ($qtyBaru < 0) {
                $nama = $baris?->barang?->nama_barang ?? Barang::query()->whereKey($barangId)->value('nama_barang') ?? '#' . $barangId;
                $peringatan[] = 'Qty ' . $nama . ' di order lebih sedikit dari jumlah siswa yang dipindah, jadi dibuat 0. Periksa qty-nya di Ubah order.';
                $qtyBaru = 0;
            }

            if (! $baris) {
                if ($qtyBaru > 0) {
                    $barang = Barang::query()->findOrFail($barangId);
                    $co->barangs()->create([
                        'barang_id' => $barangId,
                        'barang_varian_id' => null,
                        'qty' => $qtyBaru,
                        'satuan' => $barang->satuan,
                        'harga' => (int) ($barang->harga ?? 0),
                        'parent_id' => null,
                    ]);
                }
            } elseif ($qtyBaru === 0) {
                $baris->delete();
            } else {
                $baris->update(['qty' => $qtyBaru]);
            }
        }

        return $peringatan;
    }

    private function order(Request $request, string $id): CustomerOrder
    {
        return $this->applyPenyediaScope(CustomerOrder::query(), $request->user())->findOrFail($id);
    }

    private function siswaOrder(CustomerOrder $co)
    {
        return CustomerOrderSiswa::query()
            ->where('customer_order_siswas.customer_order_id', $co->id)
            ->join('siswas', 'siswas.id', '=', 'customer_order_siswas.siswa_id')
            ->orderBy('customer_order_siswas.id')
            ->get(['customer_order_siswas.*', 'siswas.nama as nama_siswa', 'siswas.jenis_kelamin', 'siswas.tingkat_kelas']);
    }

    /**
     * Jenis ukuran yang bisa diubah: dari nama barang di master ("BAJU UK. 7" -> Ukuran Baju),
     * hanya jenis yang punya kolom di Data Siswa (baju, celana, rok, sepatu).
     *
     * @return list<array{jenis: string, judul: string, pivot: string, ukuran: array<string, ?int>, gender: ?string}>
     */
    private function jenisUkuran(Request $request): array
    {
        $user = $request->user();
        $kolom = (new ImportOrderSekolah($user, fn (Builder $q) => $this->applyPenyediaScope($q, $user)))->kolomBarang();

        $jenis = [];
        foreach ($kolom['ukuran'] as $nama => $u) {
            if ($u['pivot']) {
                $jenis[] = ['jenis' => $nama, 'judul' => $u['judul'], 'pivot' => $u['pivot'], 'ukuran' => $u['ukuran'], 'gender' => $u['gender']];
            }
        }

        return $jenis;
    }

    private function pesanTerverifikasi(): string
    {
        return 'Order sudah diverifikasi, jadi ukuran siswa tidak bisa diubah. Batalkan verifikasi dulu bila memang perlu diubah.';
    }
}
