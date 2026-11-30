<?php

namespace App\Services;

use App\Models\CustomerOrderBarang;
use App\Models\Media;
use App\Models\Pengeluaran;
use App\Models\SuratJalanCustomer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Cetak gabungan surat jalan customer.
 *
 * Beberapa surat jalan dari order dan sekolah yang sama dicetak menjadi satu
 * dokumen dengan satu QR, yaitu QR surat jalan induk. Datanya tidak dipindah:
 * tiap surat jalan tetap memegang pengeluarannya sendiri, anggota hanya
 * ditandai lewat gabung_ke_id. Begitu induk diterima, anggota yang belum
 * diterima ikut diterima dengan data penerimaan dan foto yang sama.
 *
 * Pencocokan selalu memakai id order dan id sekolah, bukan nomor order,
 * karena nomor order tidak unik antar sekolah.
 */
class SuratJalanGabunganService
{
    /**
     * Semua surat jalan aktif dari order dan sekolah yang sama, termasuk surat jalan itu sendiri.
     */
    public function saudara(SuratJalanCustomer $suratJalan, bool $lock = false): Collection
    {
        if (! $suratJalan->customer_order_id || ! $suratJalan->customer_id) {
            return $suratJalan->newCollection([$suratJalan]);
        }

        $query = SuratJalanCustomer::query()
            ->where('customer_order_id', $suratJalan->customer_order_id)
            ->where('customer_id', $suratJalan->customer_id)
            ->orderBy('tanggal')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * Anggota aktif sebuah induk, urut tanggal lalu id.
     */
    public function anggota(SuratJalanCustomer $induk, bool $lock = false): Collection
    {
        $query = SuratJalanCustomer::query()
            ->where('gabung_ke_id', $induk->id)
            ->orderBy('tanggal')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * Surat jalan yang dicetak dalam satu dokumen gabungan: induk lalu anggotanya.
     */
    public function suratJalanCetak(SuratJalanCustomer $induk): Collection
    {
        return collect([$induk])->concat($this->anggota($induk))->values();
    }

    public function sudahVerifikasi(SuratJalanCustomer $suratJalan): bool
    {
        return $suratJalan->status_pengiriman === 'verified' && (int) $suratJalan->is_verifikasi === 1;
    }

    /**
     * Anggota yang masih menunggu diterima tapi belum diverifikasi.
     * Selama masih ada, induknya belum boleh diselesaikan.
     */
    public function anggotaBelumVerifikasi(SuratJalanCustomer $induk): Collection
    {
        return $this->anggota($induk)
            ->reject(fn (SuratJalanCustomer $sj) => $sj->is_terima)
            ->reject(fn (SuratJalanCustomer $sj) => $this->sudahVerifikasi($sj))
            ->values();
    }

    /**
     * Id induk dari kelompok gabungan tempat surat jalan ini berada, atau null bila berdiri sendiri.
     */
    public function idKelompok(SuratJalanCustomer $suratJalan, Collection $saudara): ?int
    {
        if ($suratJalan->gabung_ke_id) {
            return (int) $suratJalan->gabung_ke_id;
        }

        $punyaAnggota = $saudara->contains(
            fn (SuratJalanCustomer $sj) => (int) $sj->gabung_ke_id === (int) $suratJalan->id
        );

        return $punyaAnggota ? (int) $suratJalan->id : null;
    }

    /**
     * Induk yang disarankan saat pop-up dibuka: induk kelompoknya bila sudah digabung,
     * selain itu surat jalan tertua yang belum diterima dan belum ikut gabungan lain.
     */
    public function indukDisarankan(SuratJalanCustomer $suratJalan, Collection $saudara): int
    {
        $kelompok = $this->idKelompok($suratJalan, $saudara);
        if ($kelompok !== null) {
            $induk = $saudara->firstWhere('id', $kelompok);
            if ($induk && ! $induk->is_terima) {
                return (int) $induk->id;
            }
        }

        $tertua = $saudara->first(
            fn (SuratJalanCustomer $sj) => ! $sj->is_terima && ! $sj->gabung_ke_id
        );

        return (int) ($tertua?->id ?? $suratJalan->id);
    }

    /**
     * Simpan susunan gabungan untuk satu induk.
     *
     * Kelompok lama tempat induk berada dianggap sedang diubah: anggotanya yang
     * belum diterima dilepas dulu, lalu anggota baru dipasang. Surat jalan yang
     * sudah diterima tidak pernah diubah. Daftar anggota kosong berarti gabungan
     * dibatalkan.
     *
     * @throws ValidationException
     */
    public function simpan(SuratJalanCustomer $induk, iterable $anggotaIds, ?int $userId = null): Collection
    {
        return DB::transaction(function () use ($induk, $anggotaIds, $userId) {
            $induk = SuratJalanCustomer::query()->lockForUpdate()->find($induk->id);
            if (! $induk) {
                throw ValidationException::withMessages(['surat_jalan' => 'Surat jalan induk tidak ditemukan atau sudah dihapus.']);
            }
            if (! $induk->customer_order_id || ! $induk->customer_id) {
                throw ValidationException::withMessages(['surat_jalan' => 'Surat jalan ' . $induk->nomor_surat_jalan . ' tidak terhubung ke order, jadi tidak bisa digabung.']);
            }
            if ($induk->is_terima) {
                throw ValidationException::withMessages(['surat_jalan' => 'Surat jalan ' . $induk->nomor_surat_jalan . ' sudah diterima, gabungannya tidak bisa diubah lagi.']);
            }

            $saudara = $this->saudara($induk, true)->keyBy('id');
            $anggotaIds = collect($anggotaIds)
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->reject(fn (int $id) => $id === (int) $induk->id)
                ->values();

            $kelompokLama = $this->anggotaKelompok($induk, $saudara);

            $errors = [];
            foreach ($anggotaIds as $id) {
                $sj = $saudara->get($id);
                if (! $sj) {
                    $errors[] = 'Surat jalan #' . $id . ' bukan milik order dan sekolah yang sama, atau sudah dihapus.';

                    continue;
                }
                // Yang belum diverifikasi boleh digabung dan dicetak; verifikasi baru wajib
                // saat pengiriman diselesaikan (lihat anggotaBelumVerifikasi).
                if ($sj->is_terima) {
                    $errors[] = $sj->nomor_surat_jalan . ' sudah diterima, tidak bisa digabung lagi.';
                }

                $kelompok = $this->idKelompok($sj, $saudara);
                if ($kelompok !== null && ! $kelompokLama->contains($sj->id)) {
                    $errors[] = $sj->nomor_surat_jalan . ' sedang ikut gabungan '
                        . ($saudara->get($kelompok)?->nomor_surat_jalan ?? '#' . $kelompok)
                        . '. Ubah dari gabungan itu dulu.';
                }
            }
            if ($errors !== []) {
                throw ValidationException::withMessages(['anggota_ids' => $errors]);
            }

            $semua = collect([$induk])->concat($anggotaIds->map(fn (int $id) => $saudara->get($id)));
            $pelanggaranQty = $this->periksaQty(
                (int) $induk->customer_order_id,
                $this->pengeluaranDariPivot($semua)
            );
            if ($pelanggaranQty !== []) {
                throw ValidationException::withMessages(['qty' => $pelanggaranQty]);
            }

            // Kelompok lama yang sedang diubah dilepas, lalu anggota baru dipasang ke induk.
            // Hanya baris yang benar-benar berubah yang disimpan; yang sudah diterima dibiarkan sebagai riwayat.
            $tujuan = [];
            foreach ($kelompokLama as $id) {
                $tujuan[$id] = null;
            }
            foreach ($anggotaIds as $id) {
                $tujuan[$id] = (int) $induk->id;
            }
            $tujuan[(int) $induk->id] = null;

            foreach ($tujuan as $id => $gabungKe) {
                $sj = (int) $id === (int) $induk->id ? $induk : $saudara->get($id);
                if (! $sj || $sj->is_terima) {
                    continue;
                }
                $sekarang = $sj->gabung_ke_id ? (int) $sj->gabung_ke_id : null;
                if ($sekarang === $gabungKe) {
                    continue;
                }
                $sj->gabung_ke_id = $gabungKe;
                $sj->last_updated_by = $userId ?? $sj->last_updated_by;
                $sj->save();
            }

            return $this->anggota($induk);
        });
    }

    /**
     * Bandingkan qty barang yang dikirim lewat pengeluaran-pengeluaran ini dengan qty order.
     * Qty dihitung di level terkecil (varian bila ada, selain itu barang induknya).
     *
     * @return array<int, string> daftar pelanggaran; kosong berarti aman
     */
    public function periksaQty(int $customerOrderId, Collection $pengeluarans): array
    {
        $items = $pengeluarans
            ->flatMap(fn (Pengeluaran $pengeluaran) => $pengeluaran->barangs)
            ->values();
        $punyaAnak = $items->whereNotNull('parent_id')->pluck('parent_id')->map(fn ($id) => (int) $id)->unique();
        $daun = $items->reject(fn ($item) => $punyaAnak->contains((int) $item->id));

        $baris = CustomerOrderBarang::query()
            ->with(['barang:id,nama_barang', 'varianBarang:id,nama_varian'])
            ->where('customer_order_id', $customerOrderId)
            ->get()
            ->keyBy('id');

        $dikirim = [];
        $tidakDiOrder = [];
        foreach ($daun as $item) {
            $qty = (int) ($item->qty ?? 0);
            // Baris lama tanpa customer_order_barang_id dicocokkan lewat barang dan variannya.
            $barisOrder = $item->customer_order_barang_id
                ? $baris->get((int) $item->customer_order_barang_id)
                : $baris->first(fn ($line) => (int) $line->barang_id === (int) $item->barang_id
                    && (int) ($line->barang_varian_id ?? 0) === (int) ($item->barang_varian_id ?? 0));

            if (! $barisOrder) {
                $label = $this->labelBarang($item);
                $tidakDiOrder[$label] = ($tidakDiOrder[$label] ?? 0) + $qty;

                continue;
            }

            $dikirim[$barisOrder->id] = ($dikirim[$barisOrder->id] ?? 0) + $qty;
        }

        $pelanggaran = [];
        foreach ($dikirim as $barisId => $qty) {
            $line = $baris->get($barisId);
            if ($qty > (int) $line->qty) {
                $pelanggaran[] = $this->labelBarang($line) . ': dikirim ' . $qty . ', order hanya ' . (int) $line->qty . '.';
            }
        }
        foreach ($tidakDiOrder as $label => $qty) {
            $pelanggaran[] = $label . ': dikirim ' . $qty . ', tapi barang ini tidak ada di order.';
        }

        return $pelanggaran;
    }

    /**
     * Data surat jalan untuk dicetak gabungan: salinan induk (tidak pernah disimpan)
     * dengan nomor, koli, karung, kardus, rincian koli, dan catatan semua surat jalan digabung.
     * QR tetap memakai id induk.
     */
    public function suratJalanUntukCetak(SuratJalanCustomer $induk, Collection $semua): SuratJalanCustomer
    {
        $cetak = clone $induk;
        if ($semua->count() < 2) {
            return $cetak;
        }

        $gabungTeks = function (string $kolom, string $pemisah) use ($semua): ?string {
            $isi = $semua
                ->filter(fn (SuratJalanCustomer $sj) => trim((string) $sj->{$kolom}) !== '')
                ->map(fn (SuratJalanCustomer $sj) => $sj->nomor_surat_jalan . ': ' . trim((string) $sj->{$kolom}));

            return $isi->isEmpty() ? null : $isi->implode($pemisah);
        };

        $cetak->forceFill([
            'nomor_surat_jalan' => $semua->pluck('nomor_surat_jalan')->filter()->implode(' + '),
            'jumlah_koli' => (int) $semua->sum(fn (SuratJalanCustomer $sj) => (int) ($sj->jumlah_koli ?? 0)),
            'jumlah_karung' => (int) $semua->sum(fn (SuratJalanCustomer $sj) => (int) ($sj->jumlah_karung ?? 0)),
            'jumlah_kardus' => (int) $semua->sum(fn (SuratJalanCustomer $sj) => (int) ($sj->jumlah_kardus ?? 0)),
            'rincian_koli' => $gabungTeks('rincian_koli', "\n") ?? '',
            'catatan' => $gabungTeks('catatan', '; '),
        ]);

        return $cetak;
    }

    /**
     * Salin data penerimaan induk ke anggotanya yang belum diterima.
     * Wajib dipanggil di dalam transaksi yang sama dengan penyimpanan induk.
     *
     * @param  array<string, mixed>  $data  kolom surat jalan yang baru diisikan ke induk
     * @param  iterable<Media>  $mediaBaru  foto/PDF yang baru dilampirkan ke induk
     * @return Collection anggota yang ikut diselesaikan
     */
    public function selesaikanAnggota(SuratJalanCustomer $induk, array $data, iterable $mediaBaru = [], ?int $userId = null): Collection
    {
        $anggota = $this->anggota($induk, true)
            ->reject(fn (SuratJalanCustomer $sj) => $sj->is_terima)
            ->values();

        $belum = $anggota->reject(fn (SuratJalanCustomer $sj) => $this->sudahVerifikasi($sj));
        if ($belum->isNotEmpty()) {
            throw new RuntimeException('Surat jalan gabungan belum diverifikasi: '
                . $belum->pluck('nomor_surat_jalan')->implode(', ') . '.');
        }

        foreach ($anggota as $sj) {
            $sj->fill($data);
            $sj->last_updated_by = $userId ?? $sj->last_updated_by;
            $sj->save();

            foreach ($mediaBaru as $media) {
                // File fisiknya dipakai bersama; foto pengiriman tidak pernah dihapus dari disk.
                $sj->media()->create([
                    'collection' => $media->collection,
                    'disk' => $media->disk,
                    'path' => $media->path,
                    'original_name' => $media->original_name,
                    'mime_type' => $media->mime_type,
                    'size' => $media->size,
                ]);
            }
        }

        return $anggota;
    }

    /**
     * Lepas ikatan gabungan saat surat jalan dihapus, supaya tidak ada anggota
     * yang menunjuk ke induk yang sudah tidak ada. Pemanggil yang menyimpan $suratJalan.
     */
    public function lepasSaatDihapus(SuratJalanCustomer $suratJalan, ?int $userId = null): void
    {
        foreach ($this->anggota($suratJalan, true) as $anggota) {
            $anggota->gabung_ke_id = null;
            $anggota->last_updated_by = $userId ?? $anggota->last_updated_by;
            $anggota->save();
        }

        $suratJalan->gabung_ke_id = null;
    }

    /**
     * Id surat jalan dalam kelompok gabungan tempat surat jalan ini berada (induk dan anggotanya).
     */
    private function anggotaKelompok(SuratJalanCustomer $suratJalan, Collection $saudara): Collection
    {
        $kelompok = $this->idKelompok($suratJalan, $saudara);
        if ($kelompok === null) {
            return collect([(int) $suratJalan->id]);
        }

        return $saudara
            ->filter(fn (SuratJalanCustomer $sj) => (int) $sj->id === $kelompok || (int) $sj->gabung_ke_id === $kelompok)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->push((int) $suratJalan->id)
            ->unique()
            ->values();
    }

    /**
     * Pengeluaran yang terpasang di surat jalan-surat jalan ini, lengkap dengan barangnya.
     *
     * @throws ValidationException bila ada surat jalan tanpa pengeluaran
     */
    private function pengeluaranDariPivot(Collection $suratJalans): Collection
    {
        $pengeluarans = collect();
        foreach ($suratJalans as $sj) {
            $milik = $sj->pengeluarans()
                ->with(['barangs.barang:id,nama_barang', 'barangs.varianBarang:id,nama_varian'])
                ->get();
            if ($milik->isEmpty()) {
                throw ValidationException::withMessages(['surat_jalan' => 'Surat jalan ' . $sj->nomor_surat_jalan . ' tidak punya data pengeluaran, jadi tidak bisa digabung.']);
            }
            $pengeluarans = $pengeluarans->concat($milik);
        }

        return $pengeluarans->unique('id')->values();
    }

    private function labelBarang($item): string
    {
        $nama = optional($item->barang)->nama_barang ?: ('Barang #' . $item->barang_id);
        $varian = optional($item->varianBarang)->nama_varian;

        return $varian ? $nama . ' (' . $varian . ')' : $nama;
    }
}
