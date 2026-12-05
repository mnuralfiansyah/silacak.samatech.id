<?php

namespace App\Imports\Master;

use App\Models\Kecamatan;

/** Kecamatan dipakai bersama semua penyedia. Kotanya dibaca dari kode: 63.71.03 ada di kota 63.71. */
class KecamatanImport extends ImportKodeNama
{
    public function nama(): string
    {
        return 'Kecamatan';
    }

    protected function model(): string
    {
        return Kecamatan::class;
    }

    protected function kolomKode(): ?string
    {
        return 'kode_kecamatan';
    }

    protected function kolomNama(): string
    {
        return 'nama_kecamatan';
    }

    protected function pakaiPenyedia(): bool
    {
        return false;
    }

    public function kolom(): array
    {
        return [
            'kode_kecamatan' => [
                'judul' => 'Kode Kecamatan', 'alias' => ['Kode'],
                'aturan' => ['string', 'max:255'], 'teks' => true,
                'keterangan' => 'Kode wilayah BPS (provinsi.kota.kecamatan). Dua bagian pertama menunjukkan kotanya.', 'contoh' => '63.71.03',
            ],
            'nama_kecamatan' => [
                'judul' => 'Nama Kecamatan', 'alias' => ['Kecamatan', 'Nama'], 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Nama yang sama bisa ada di beberapa kota; isi kode supaya tidak tertukar.', 'contoh' => 'Banjarmasin Barat',
            ],
        ];
    }

    public function catatan(): array
    {
        return ['Data kecamatan dipakai bersama oleh semua penyedia. Kota kecamatan dibaca dari kodenya, jadi pastikan kode kotanya sudah ada di master Kota.'];
    }
}
