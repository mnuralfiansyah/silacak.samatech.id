<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Support\KelompokBarang;
use Illuminate\Support\Facades\DB;

/**
 * Rincian per barang satu atau banyak order sekolah untuk halaman Detail dan export
 * Laporan Order Sekolah: qty order, disortir, dikirim, dan diterima sekolah.
 *
 * Angkanya bertingkat: Disortir = semua sorting aktif, Dikirim = sorting yang sudah
 * masuk surat jalan aktif, Diterima = sorting di surat jalan yang sudah diverifikasi
 * dan diterima (sama dengan pemeriksaan klop di RingkasanOrderSekolahService). Qty
 * dihitung di level terkecil (baris varian bila ada, selain itu baris induknya).
 *
 * Semua order diambil sekaligus dengan beberapa kueri, berapa pun jumlah ordernya,
 * supaya Download semua tetap cepat.
 */
class RincianOrderSekolahService
{
    /** Jumlah order per putaran kueri, supaya daftar id di kueri tidak terlalu panjang. */
    private const ORDER_PER_PUTARAN = 1000;

    public function __construct(private CustomerOrderReportStatusService $statusLaporan)
    {
    }

    /**
     * Identitas, status, dan rincian barang setiap order, urut sesuai $orderIds.
     * Order yang tidak ada (atau sudah dihapus) dilewati.
     *
     * @param  iterable<int>  $orderIds
     * @param  array<int, string>|null  $statusPerOrder  status laporan per order; null = dihitung di sini
     * @return array<int, array<string, mixed>>
     */
    public function untuk(iterable $orderIds, ?array $statusPerOrder = null): array
    {
        $ids = collect($orderIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            return [];
        }

        $statusPerOrder ??= $this->statusLaporan
            ->klasifikasi(CustomerOrder::query()->whereIn('customer_orders.id', $ids))['status'];

        $hasil = [];
        foreach (array_chunk($ids, self::ORDER_PER_PUTARAN) as $putaran) {
            $hasil += $this->hitung($putaran, $statusPerOrder);
        }

        return $hasil;
    }

    /**
     * Riwayat sorting dan surat jalan satu order untuk halaman Detail.
     *
     * @return list<array{tahap: string, id: int, nomor: string, tanggal: ?string, qty: ?int, status: string, warna: string, keterangan: string}>
     */
    public function riwayat(int $orderId): array
    {
        $sortir = $this->barisSortir([$orderId]);
        $qtySortir = [];
        foreach ($sortir as $baris) {
            $qtySortir[(int) $baris->pengeluaran_id] = ($qtySortir[(int) $baris->pengeluaran_id] ?? 0) + (int) $baris->qty;
        }

        $riwayat = [];
        $sorting = DB::table('pengeluarans as p')
            ->leftJoin('gudangs as g', 'g.id', '=', 'p.gudang_id')
            ->where('p.customer_order_id', $orderId)
            ->whereNull('p.deleted_at')
            ->orderBy('p.tanggal')
            ->orderBy('p.id')
            ->get(['p.id', 'p.nomor', 'p.tanggal', 'p.is_verified', 'g.nama_gudang']);
        foreach ($sorting as $p) {
            $riwayat[] = [
                'tahap' => 'sorting',
                'id' => (int) $p->id,
                'nomor' => (string) $p->nomor,
                'tanggal' => $p->tanggal ? $this->tanggal($p->tanggal) : null,
                'qty' => $qtySortir[(int) $p->id] ?? 0,
                'status' => $p->is_verified ? 'Terverifikasi' : 'Belum diverifikasi',
                'warna' => $p->is_verified ? 'secondary' : 'warning',
                'keterangan' => (string) ($p->nama_gudang ?? ''),
            ];
        }

        $tautan = $this->tautanSuratJalan([$orderId]);
        if ($tautan === []) {
            return $riwayat;
        }

        // Qty surat jalan = qty sorting yang dibawanya.
        $qtySuratJalan = [];
        foreach ($tautan as $baris) {
            if ($baris->pengeluaran_id !== null) {
                $qtySuratJalan[(int) $baris->sj_id][(int) $baris->pengeluaran_id] = $qtySortir[(int) $baris->pengeluaran_id] ?? 0;
            }
        }

        $suratJalan = DB::table('surat_jalan_customers')
            ->whereIn('id', array_values(array_unique(array_map(fn ($baris) => (int) $baris->sj_id, $tautan))))
            ->whereNull('deleted_at')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get(['id', 'nomor_surat_jalan', 'tanggal', 'is_verifikasi', 'is_terima', 'tanggal_terima', 'status_pengiriman', 'nama_penerima', 'nama_kurir', 'jumlah_koli']);
        foreach ($suratJalan as $sj) {
            $diterima = (int) $sj->is_verifikasi === 1 && (bool) $sj->is_terima;
            $koli = (int) $sj->jumlah_koli > 0 ? (int) $sj->jumlah_koli . ' koli' : null;
            if ($diterima) {
                $status = 'Diterima' . ($sj->tanggal_terima ? ' ' . $this->tanggal($sj->tanggal_terima) : '');
                $keterangan = array_filter([$sj->nama_penerima ? 'Penerima: ' . $sj->nama_penerima : null, $koli]);
            } else {
                $status = $sj->is_terima ? 'Diterima, belum diverifikasi' : 'Dalam pengiriman';
                $keterangan = array_filter([$sj->nama_kurir ? 'Kurir: ' . $sj->nama_kurir : null, $koli]);
            }
            $qty = $qtySuratJalan[(int) $sj->id] ?? null;
            $riwayat[] = [
                'tahap' => 'surat_jalan',
                'id' => (int) $sj->id,
                'nomor' => (string) $sj->nomor_surat_jalan,
                'tanggal' => $sj->tanggal ? $this->tanggal($sj->tanggal) : null,
                'qty' => $qty === null ? null : array_sum($qty),
                'status' => $status,
                'warna' => $diterima ? 'success' : 'primary',
                'keterangan' => implode(' · ', $keterangan),
            ];
        }

        return $riwayat;
    }

    /**
     * Angka satu order per kelompok dan kategori barang, seperti tabel Progres per Kategori
     * Barang di Laporan Sorting: Seragam & Atribut (Baju, Celana, Rok, ...), Tas, Sepatu,
     * Alat Tulis, atau kelompok kategori proyek itu sendiri. Hanya kelompok yang ada barangnya.
     *
     * Dijumlahkan dari rincian barang untuk(). Belum diterima = jumlah kurang per barang, jadi
     * ukuran yang lebih tidak menutupi ukuran lain yang kurang. Angka "_sesuai" dibatasi qty
     * order per barang dan dipakai untuk batang progres.
     *
     * @param  array  $data  satu order dari untuk()
     * @param  KelompokBarang  $kelompok  kelompok dari semua order proyek (LaporanSortingService::kelompokDari)
     * @return array{kelompok: list<array<string, mixed>>, total: array<string, int>}
     */
    public static function perKategori(array $data, KelompokBarang $kelompok): array
    {
        $nol = [
            'order' => 0, 'disortir' => 0, 'dikirim' => 0, 'diterima' => 0, 'belum_diterima' => 0,
            'disortir_sesuai' => 0, 'dikirim_sesuai' => 0, 'diterima_sesuai' => 0, 'jumlah_barang' => 0,
        ];
        $tambah = function (array $angka, array $b): array {
            $angka['order'] += $b['order'];
            $angka['disortir'] += $b['disortir'];
            $angka['dikirim'] += $b['dikirim'];
            $angka['diterima'] += $b['diterima'];
            $angka['belum_diterima'] += $b['kurang'];
            $angka['disortir_sesuai'] += min($b['disortir'], $b['order']);
            $angka['dikirim_sesuai'] += min($b['dikirim'], $b['order']);
            $angka['diterima_sesuai'] += min($b['diterima'], $b['order']);
            $angka['jumlah_barang']++;

            return $angka;
        };

        $perKelompok = [];
        $total = $nol;
        foreach ($data['barang'] as $b) {
            $nama = KelompokBarang::rapikan($b['kategori']);
            $kunci = $kelompok->kunci($nama);
            $perKelompok[$kunci] ??= $nol + ['kategori' => []];
            $perKelompok[$kunci]['kategori'][$nama] = $tambah($perKelompok[$kunci]['kategori'][$nama] ?? $nol, $b);
            $perKelompok[$kunci] = $tambah($perKelompok[$kunci], $b);
            $total = $tambah($total, $b);
        }

        $hasil = [];
        foreach ($kelompok->daftar() as $kunci => $info) {
            if (! isset($perKelompok[$kunci])) {
                continue;
            }
            $kategori = $perKelompok[$kunci]['kategori'];
            uksort($kategori, fn (string $a, string $b) => (($a === KelompokBarang::TANPA_KATEGORI) <=> ($b === KelompokBarang::TANPA_KATEGORI))
                ?: strnatcasecmp($a, $b));
            // Kelompok kategori sendiri berisi satu kategori bernama sama: baris kategorinya tidak diulang.
            $berulang = $info['sendiri'] && count($kategori) === 1
                && mb_strtolower((string) array_key_first($kategori)) === mb_strtolower($info['judul']);

            $hasil[] = ['kunci' => $kunci, 'judul' => $info['judul'], 'ikon' => $info['ikon'], 'sendiri' => $info['sendiri']]
                + array_diff_key($perKelompok[$kunci], ['kategori' => true])
                + ['kategori' => $berulang ? [] : array_map(
                    fn (string $nama, array $angka) => ['nama' => $nama] + $angka,
                    array_keys($kategori),
                    $kategori
                )];
        }

        return ['kelompok' => $hasil, 'total' => $total];
    }

    /**
     * Keterangan satu barang dalam kalimat, misalnya "Dalam pengiriman 4, belum disortir 2".
     */
    public static function teksKeterangan(array $barang): string
    {
        $bagian = array_map(fn (array $k) => $k['teks'], $barang['keterangan']);
        if ($bagian === []) {
            return 'Lengkap';
        }

        return implode(', ', array_map(
            fn (string $teks, int $i) => $i === 0 ? $teks : mb_strtolower(mb_substr($teks, 0, 1)) . mb_substr($teks, 1),
            $bagian,
            array_keys($bagian)
        ));
    }

    /**
     * Nama sekolah dipersingkat untuk nama sheet dan file: "SD Negeri" jadi "SDN".
     */
    public static function singkatSekolah(string $nama): string
    {
        $nama = preg_replace_callback(
            '/\bS(D|MP|MA|MK)\s+NEGERI\b/iu',
            fn (array $m) => 'S' . strtoupper($m[1]) . 'N',
            trim($nama)
        );

        return preg_replace('/\s+/u', ' ', (string) $nama);
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, string>  $statusPerOrder
     * @return array<int, array<string, mixed>>
     */
    private function hitung(array $ids, array $statusPerOrder): array
    {
        $header = DB::table('customer_orders as co')
            ->leftJoin('customers as c', function ($join) {
                $join->on('c.id', '=', 'co.customer_id')->whereNull('c.deleted_at');
            })
            ->leftJoin('kotas as k', function ($join) {
                $join->on('k.id', '=', 'c.kota_id')->whereNull('k.deleted_at');
            })
            ->leftJoin('kecamatans as kc', function ($join) {
                $join->on('kc.id', '=', 'c.kecamatan_id')->whereNull('kc.deleted_at');
            })
            ->whereIn('co.id', $ids)
            ->whereNull('co.deleted_at')
            ->get(['co.id', 'co.proyek_id', 'co.nomor', 'co.tanggal', 'co.nama_customer', 'co.jumlah_siswa', 'c.nama_customer as nama_sekolah', 'k.nama_kota', 'kc.nama_kecamatan'])
            ->keyBy('id');

        $qty = [];
        $tambah = function (int $orderId, $barangId, $varianId, string $kolom, int $nilai) use (&$qty): void {
            $kunci = $barangId . '|' . $varianId;
            $qty[$orderId][$kunci] ??= [
                'barang_id' => $barangId === null ? null : (int) $barangId,
                'barang_varian_id' => $varianId === null ? null : (int) $varianId,
                'order' => 0, 'disortir' => 0, 'dikirim' => 0, 'diterima' => 0,
            ];
            $qty[$orderId][$kunci][$kolom] += $nilai;
        };

        foreach ($this->qtyOrder($ids) as $baris) {
            $tambah((int) $baris->customer_order_id, $baris->barang_id, $baris->barang_varian_id, 'order', (int) $baris->qty);
        }

        // Sorting yang sudah masuk surat jalan aktif: true bila salah satu surat jalannya
        // sudah diverifikasi dan diterima. Surat jalan per order untuk ringkasan identitas.
        $statusSortir = [];
        $suratJalan = [];
        foreach ($this->tautanSuratJalan($ids) as $baris) {
            $suratJalan[(int) $baris->order_id][(int) $baris->sj_id] = (bool) $baris->diterima;
            if ($baris->pengeluaran_id !== null) {
                $id = (int) $baris->pengeluaran_id;
                $statusSortir[$id] = ($statusSortir[$id] ?? false) || (bool) $baris->diterima;
            }
        }

        foreach ($this->barisSortir($ids) as $baris) {
            $orderId = (int) $baris->customer_order_id;
            $nilai = (int) $baris->qty;
            $tambah($orderId, $baris->barang_id, $baris->barang_varian_id, 'disortir', $nilai);
            $status = $statusSortir[(int) $baris->pengeluaran_id] ?? null;
            if ($status !== null) {
                $tambah($orderId, $baris->barang_id, $baris->barang_varian_id, 'dikirim', $nilai);
                if ($status) {
                    $tambah($orderId, $baris->barang_id, $baris->barang_varian_id, 'diterima', $nilai);
                }
            }
        }

        $nama = $this->namaBarang($qty);
        $proyekRakitan = \App\Models\Proyek::idRakitan();
        $hasil = [];
        foreach ($ids as $id) {
            $order = $header->get($id);
            if ($order === null) {
                continue;
            }

            $barang = array_map(fn (array $angka) => $this->barisBarang($angka, $nama($angka)), array_values($qty[$id] ?? []));
            // Per kategori (tanpa kategori di akhir), lalu nama; urutan alami: "UK. 9" sebelum "UK. 10".
            usort($barang, fn (array $a, array $b) => (($a['kategori'] === null) <=> ($b['kategori'] === null))
                ?: strnatcasecmp((string) $a['kategori'], (string) $b['kategori'])
                ?: strnatcasecmp($a['nama'], $b['nama']));
            $total = ['order' => 0, 'disortir' => 0, 'dikirim' => 0, 'diterima' => 0, 'kurang' => 0, 'lebih' => 0, 'belum_disortir' => 0];
            foreach ($barang as $b) {
                foreach ($total as $kolom => $nilai) {
                    $total[$kolom] = $nilai + $b[$kolom];
                }
            }

            $status = $statusPerOrder[$id] ?? RingkasanOrderSekolahService::MENUNGGU_SORTING;
            // Label mengikuti tipe proyek ordernya: standar (srg) atau rakitan (kubar).
            $rakitan = $order->proyek_id !== null && in_array((int) $order->proyek_id, $proyekRakitan, true);
            if ($rakitan) {
                // Rakitan: kolom Selesai untuk cetak. Selesai = berita acara divalidasi admin; saat itu
                // seluruh qty order sekolah selesai dirakit, sebelumnya nol. Proyek standar tidak punya kolom ini.
                $sudahSelesai = $status === RingkasanOrderSekolahService::SELESAI;
                foreach ($barang as $i => $b) {
                    $barang[$i]['selesai'] = $sudahSelesai ? $b['order'] : 0;
                }
                $total['selesai'] = $sudahSelesai ? $total['order'] : 0;
            }
            $labelStatus = CustomerOrderReportStatusService::label($rakitan);
            $sjOrder = $suratJalan[$id] ?? [];
            $namaOrder = trim((string) $order->nama_customer);
            $hasil[$id] = [
                'id' => $id,
                'nomor' => (string) $order->nomor,
                'tanggal' => $order->tanggal ? $this->tanggal($order->tanggal) : '',
                'sekolah' => $namaOrder !== '' ? $namaOrder : (trim((string) $order->nama_sekolah) ?: '-'),
                'kota' => $order->nama_kota,
                'kecamatan' => $order->nama_kecamatan,
                'jumlah_siswa' => (int) $order->jumlah_siswa,
                'status' => $status,
                'status_label' => $labelStatus[$status] ?? $status,
                'rakitan' => $rakitan,
                'surat_jalan' => ['jumlah' => count($sjOrder), 'diterima' => count(array_filter($sjOrder))],
                'barang' => $barang,
                'total' => $total,
            ];
        }

        return $hasil;
    }

    /**
     * Satu baris barang lengkap dengan kurang, lebih, dan keterangan posisi barang
     * yang belum diterima.
     */
    private function barisBarang(array $angka, array $nama): array
    {
        $order = $angka['order'];
        $diterima = $angka['diterima'];
        $belumDisortir = max($order - $angka['disortir'], 0);
        $keterangan = [];
        if ($order === 0) {
            $keterangan[] = ['jenis' => 'lebih', 'qty' => 0, 'teks' => 'Tidak ada di order'];
        }
        if (($n = $angka['dikirim'] - $diterima) > 0) {
            $keterangan[] = ['jenis' => 'kirim', 'qty' => $n, 'teks' => 'Dalam pengiriman ' . $n];
        }
        if (($n = $angka['disortir'] - $angka['dikirim']) > 0) {
            $keterangan[] = ['jenis' => 'sortir', 'qty' => $n, 'teks' => 'Belum dikirim ' . $n];
        }
        if ($belumDisortir > 0) {
            $keterangan[] = ['jenis' => 'belum', 'qty' => $belumDisortir, 'teks' => 'Belum disortir ' . $belumDisortir];
        }
        if ($order > 0 && ($n = $diterima - $order) > 0) {
            $keterangan[] = ['jenis' => 'lebih', 'qty' => $n, 'teks' => 'Lebih ' . $n];
        }

        return [
            'nama' => $nama['nama'],
            'kategori' => $nama['kategori'],
            'order' => $order,
            'disortir' => $angka['disortir'],
            'dikirim' => $angka['dikirim'],
            'diterima' => $diterima,
            'kurang' => max($order - $diterima, 0),
            'lebih' => max($diterima - $order, 0),
            'belum_disortir' => $belumDisortir,
            'keterangan' => $keterangan,
        ];
    }

    /**
     * Nama barang ("nama (varian)") dan kategorinya. Nama diurutkan alami supaya
     * "UK. 9" muncul sebelum "UK. 10".
     *
     * @param  array<int, array<string, array<string, mixed>>>  $qty
     */
    private function namaBarang(array $qty): \Closure
    {
        $barangIds = [];
        $varianIds = [];
        foreach ($qty as $barangOrder) {
            foreach ($barangOrder as $angka) {
                if ($angka['barang_id'] !== null) {
                    $barangIds[$angka['barang_id']] = true;
                }
                if ($angka['barang_varian_id'] !== null) {
                    $varianIds[$angka['barang_varian_id']] = true;
                }
            }
        }

        $barang = $barangIds === [] ? collect() : DB::table('barangs as b')
            ->leftJoin('kategori_barangs as k', 'k.id', '=', 'b.kategori_barang_id')
            ->whereIn('b.id', array_keys($barangIds))
            ->get(['b.id', 'b.nama_barang', 'k.nama_kategori_barang'])
            ->keyBy('id');
        $varian = $varianIds === [] ? collect() : DB::table('barang_varians')
            ->whereIn('id', array_keys($varianIds))
            ->pluck('nama_varian', 'id');

        return function (array $angka) use ($barang, $varian): array {
            $data = $barang->get($angka['barang_id']);
            $nama = trim((string) ($data->nama_barang ?? '')) ?: ('Barang #' . $angka['barang_id']);
            $namaVarian = $angka['barang_varian_id'] ? $varian->get($angka['barang_varian_id']) : null;
            $kategori = trim((string) ($data->nama_kategori_barang ?? ''));

            return [
                'nama' => $namaVarian ? $nama . ' (' . $namaVarian . ')' : $nama,
                'kategori' => $kategori === '' ? null : $kategori,
            ];
        };
    }

    /**
     * Qty order di level terkecil per order, barang, dan varian.
     */
    private function qtyOrder(array $orderIds)
    {
        // DISTINCT membuat MySQL 5.7 menghitung induk beranak sekali, bukan memindai anak per baris.
        $indukBeranak = DB::table('customer_order_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();

        return DB::table('customer_order_barangs as cob')
            ->leftJoinSub($indukBeranak, 'cob_induk_beranak', 'cob_induk_beranak.parent_id', '=', 'cob.id')
            ->whereIn('cob.customer_order_id', $orderIds)
            ->whereNull('cob.deleted_at')
            ->whereNull('cob_induk_beranak.parent_id')
            ->groupBy('cob.customer_order_id', 'cob.barang_id', 'cob.barang_varian_id')
            ->select('cob.customer_order_id', 'cob.barang_id', 'cob.barang_varian_id')
            ->selectRaw('COALESCE(SUM(cob.qty), 0) as qty')
            ->get();
    }

    /**
     * Qty sorting aktif di level terkecil per order, sorting, barang, dan varian.
     */
    private function barisSortir(array $orderIds)
    {
        $indukBeranak = DB::table('pengeluaran_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();

        return DB::table('pengeluaran_barangs as pb')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->leftJoinSub($indukBeranak, 'pb_induk_beranak', 'pb_induk_beranak.parent_id', '=', 'pb.id')
            ->whereIn('p.customer_order_id', $orderIds)
            ->whereNull('p.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNull('pb_induk_beranak.parent_id')
            ->groupBy('p.customer_order_id', 'p.id', 'pb.barang_id', 'pb.barang_varian_id')
            ->select('p.customer_order_id', 'p.id as pengeluaran_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->selectRaw('COALESCE(SUM(pb.qty), 0) as qty')
            ->get();
    }

    /**
     * Surat jalan aktif milik order-order ini, lewat sorting (pivot), lewat surat jalan
     * lama yang menunjuk satu baris sorting, atau lewat id order di surat jalan.
     * Satu baris per order, surat jalan, dan sorting (sorting null untuk tautan langsung).
     *
     * @return list<object{order_id: int, sj_id: int, pengeluaran_id: ?int, diterima: int}>
     */
    private function tautanSuratJalan(array $orderIds): array
    {
        $diterima = 'CASE WHEN sj.is_verifikasi = 1 AND sj.is_terima = 1 THEN 1 ELSE 0 END as diterima';

        $lewatPivot = DB::table('surat_jalan_customer_pengeluaran as sjp')
            ->join('surat_jalan_customers as sj', 'sj.id', '=', 'sjp.surat_jalan_customer_id')
            ->join('pengeluarans as p', 'p.id', '=', 'sjp.pengeluaran_id')
            ->whereIn('p.customer_order_id', $orderIds)
            ->whereNull('p.deleted_at')
            ->whereNull('sj.deleted_at')
            ->select('p.customer_order_id as order_id', 'sj.id as sj_id', 'p.id as pengeluaran_id')
            ->selectRaw($diterima);

        // Surat jalan lama (sebelum ada pivot) menunjuk satu baris pengeluaran, tanpa id order.
        $lewatSuratJalanLama = DB::table('surat_jalan_customers as sj')
            ->join('pengeluaran_barangs as pb', 'pb.id', '=', 'sj.pengeluaran_barang_id')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->whereIn('p.customer_order_id', $orderIds)
            ->whereNull('sj.customer_order_id')
            ->whereNull('sj.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNull('p.deleted_at')
            ->select('p.customer_order_id as order_id', 'sj.id as sj_id', 'p.id as pengeluaran_id')
            ->selectRaw($diterima);

        $lewatOrder = DB::table('surat_jalan_customers as sj')
            ->whereIn('sj.customer_order_id', $orderIds)
            ->whereNull('sj.deleted_at')
            ->select('sj.customer_order_id as order_id', 'sj.id as sj_id')
            ->selectRaw('NULL as pengeluaran_id')
            ->selectRaw($diterima);

        return $lewatPivot->unionAll($lewatSuratJalanLama)->unionAll($lewatOrder)->get()->all();
    }

    private function tanggal($nilai): string
    {
        return \Illuminate\Support\Carbon::parse($nilai)->format('d/m/Y');
    }
}
