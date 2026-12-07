<?php

namespace App\Imports\OrderSekolah;

use App\Imports\Master\ImportMaster;
use App\Models\Barang;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderSiswa;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cocokkan file Excel manual (format Import Order Sekolah: per siswa, atau per sekolah seperti
 * Rekap Barang) dengan order yang sudah tersimpan di sistem, per sekolah:
 *  - jumlah siswa L/P,
 *  - qty tiap barang,
 *  - format per siswa saja: daftar siswa (dicocokkan lewat nama) beserta jenis kelamin dan ukurannya.
 *
 * Tidak menyimpan apa pun. Dipakai untuk memastikan data sistem sama dengan data manual, misalnya
 * setelah import lalu ada ukuran yang diperbaiki lewat Edit Ukuran Siswa / Ubah order.
 */
class CocokkanOrderSekolah
{
    public function __construct(
        private ImportOrderSekolah $import,
        private ?Closure $saringPenyedia = null,
    ) {
    }

    /**
     * @return array{baca: array, sekolah: list<array>, hanya_di_sistem: list<array>, jumlah: array<string, int>}
     */
    public function bandingkan(string $path): array
    {
        $baca = $this->import->untukPencocokan()->periksa($path);
        $file = collect($baca['order'])->keyBy('customer_id');
        $jenis = collect($this->import->kolomBarang()['ukuran'])->filter(fn ($u) => $u['pivot'])->map(fn ($u) => ['judul' => $u['judul'], 'pivot' => $u['pivot']])->all();

        $orders = $this->lingkup(CustomerOrder::query())->orderBy('id')
            ->get(['id', 'nomor', 'customer_id', 'nama_customer', 'jumlah_pria', 'jumlah_wanita', 'jumlah_siswa']);
        $perSekolah = $orders->groupBy('customer_id');
        $idOrderFile = $orders->whereIn('customer_id', $file->keys()->all())->pluck('id')->all();
        $sekolahOrder = $orders->pluck('customer_id', 'id');

        $barangSistem = [];
        foreach (DB::table('customer_order_barangs')->whereIn('customer_order_id', $idOrderFile ?: [0])->whereNull('parent_id')->whereNull('deleted_at')
            ->groupBy('customer_order_id', 'barang_id')->select('customer_order_id', 'barang_id', DB::raw('SUM(qty) as qty'))->get() as $r) {
            $c = $sekolahOrder[$r->customer_order_id];
            $barangSistem[$c][(int) $r->barang_id] = ($barangSistem[$c][(int) $r->barang_id] ?? 0) + (int) $r->qty;
        }

        $siswaSistem = CustomerOrderSiswa::query()
            ->whereIn('customer_order_siswas.customer_order_id', $idOrderFile ?: [0])
            ->join('siswas', 'siswas.id', '=', 'customer_order_siswas.siswa_id')
            ->orderBy('customer_order_siswas.id')
            ->get(['customer_order_siswas.*', 'siswas.nama as nama_siswa', 'siswas.jenis_kelamin'])
            ->groupBy(fn ($s) => $sekolahOrder[$s->customer_order_id]);

        $namaBarang = $this->namaBarang(array_merge(
            $file->flatMap(fn ($o) => array_keys($o['barang']))->all(),
            collect($barangSistem)->flatMap(fn ($b) => array_keys($b))->all(),
        ));

        $hasil = [];
        foreach ($file as $customerId => $o) {
            $ordersSekolah = $perSekolah->get($customerId, collect());
            $baris = ['customer_id' => $customerId, 'nama' => $o['nama_sekolah'], 'baris' => $o['baris'],
                'nomor' => $ordersSekolah->pluck('nomor')->all(), 'order_id' => $ordersSekolah->first()?->id,
                'lp' => null, 'barang' => [], 'siswa' => []];

            if ($ordersSekolah->isEmpty()) {
                $hasil[] = $baris + ['status' => 'tanpa_order'];

                continue;
            }

            // [L, P, total]: order meja kursi bisa hanya punya total tanpa rincian L/P.
            $lpFile = [$o['jumlah_pria'], $o['jumlah_wanita'], $o['jumlah_siswa']];
            $lpSistem = [(int) $ordersSekolah->sum('jumlah_pria'), (int) $ordersSekolah->sum('jumlah_wanita'), (int) $ordersSekolah->sum('jumlah_siswa')];
            if ($lpFile !== $lpSistem) {
                $baris['lp'] = ['file' => $lpFile, 'sistem' => $lpSistem];
            }

            $sistem = $barangSistem[$customerId] ?? [];
            foreach (array_unique(array_merge(array_keys($o['barang']), array_keys($sistem))) as $id) {
                $qf = (int) ($o['barang'][$id] ?? 0);
                $qs = (int) ($sistem[$id] ?? 0);
                if ($qf !== $qs) {
                    $baris['barang'][] = ['nama' => $namaBarang[$id] ?? '#' . $id, 'file' => $qf, 'sistem' => $qs];
                }
            }
            usort($baris['barang'], fn ($a, $b) => strnatcasecmp($a['nama'], $b['nama']));

            // File per sekolah tidak berisi siswa: yang dibandingkan hanya L/P dan qty barang.
            if ($baca['format'] === 'siswa') {
                $baris['siswa'] = $this->bandingkanSiswa($o['siswa'], $siswaSistem->get($customerId, collect())->all(), $jenis);
            }

            $baris['status'] = $baris['lp'] || $baris['barang'] || $baris['siswa'] ? 'beda' : 'cocok';
            $hasil[] = $baris;
        }

        $hanyaDiSistem = $orders->whereNotIn('customer_id', $file->keys()->all())
            ->map(fn ($co) => ['nomor' => $co->nomor, 'nama' => $co->nama_customer, 'order_id' => $co->id])->values()->all();

        $hitung = collect($hasil)->countBy('status');

        return [
            'baca' => $baca,
            'sekolah' => $hasil,
            'hanya_di_sistem' => $hanyaDiSistem,
            'jumlah' => [
                'sekolah' => count($hasil),
                'cocok' => $hitung->get('cocok', 0),
                'beda' => $hitung->get('beda', 0),
                'tanpa_order' => $hitung->get('tanpa_order', 0),
                'hanya_di_sistem' => count($hanyaDiSistem),
                'baris_tidak_terbaca' => count($baca['kesalahan']),
            ],
        ];
    }

    /**
     * Siswa dicocokkan lewat nama (tanpa membedakan huruf besar/tanda baca). Nama yang muncul lebih
     * dari sekali dipasangkan berurutan.
     *
     * @return list<array{nama: string, pesan: string}>
     */
    private function bandingkanSiswa(array $dariFile, array $dariSistem, array $jenis): array
    {
        $kelompok = fn (iterable $daftar, Closure $nama) => collect($daftar)->groupBy(fn ($s) => ImportMaster::kunci($nama($s)))->map->values();
        $file = $kelompok($dariFile, fn ($s) => $s['nama']);
        $sistem = $kelompok($dariSistem, fn ($s) => $s->nama_siswa);

        $beda = [];
        foreach ($file->keys()->merge($sistem->keys())->unique() as $kunci) {
            $f = $file->get($kunci, collect());
            $s = $sistem->get($kunci, collect());
            for ($i = 0; $i < max($f->count(), $s->count()); $i++) {
                $sf = $f->get($i);
                $ss = $s->get($i);
                if (! $ss) {
                    $beda[] = ['nama' => $sf['nama'], 'pesan' => 'Ada di file (baris ' . $sf['baris'] . '), tidak ada di Data Siswa sistem.'];

                    continue;
                }
                if (! $sf) {
                    $beda[] = ['nama' => $ss->nama_siswa, 'pesan' => 'Ada di Data Siswa sistem, tidak ada di file.'];

                    continue;
                }

                $selisih = [];
                if ($sf['jenis_kelamin'] !== $ss->jenis_kelamin) {
                    $selisih[] = 'L/P: file ' . $sf['jenis_kelamin'] . ', sistem ' . ($ss->jenis_kelamin ?: '-');
                }
                foreach ($jenis as $j => $u) {
                    $nf = $sf['ukuran'][$j] ?? $sf['ukuran_lain'][$j] ?? null;
                    $ns = ImportOrderSekolah::ukuran($ss->{$u['pivot']});
                    if ($nf !== $ns) {
                        $selisih[] = $u['judul'] . ': file ' . ($nf ?? '-') . ', sistem ' . ($ns ?? '-');
                    }
                }
                if ($selisih) {
                    $beda[] = ['nama' => $sf['nama'], 'pesan' => 'Baris ' . $sf['baris'] . '. ' . implode('; ', $selisih) . '.'];
                }
            }
        }

        return $beda;
    }

    /** @return array<int, string> */
    private function namaBarang(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        return $ids ? Barang::withoutGlobalScopes()->whereIn('id', $ids)->pluck('nama_barang', 'id')->all() : [];
    }

    private function lingkup(Builder $query): Builder
    {
        return $this->saringPenyedia ? ($this->saringPenyedia)($query) : $query;
    }
}
