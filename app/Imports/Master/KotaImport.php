<?php

namespace App\Imports\Master;

use App\Models\Kota;

/** Kota/kabupaten dipakai bersama semua penyedia, jadi tidak disaring penyedia. */
class KotaImport extends ImportKodeNama
{
    public function nama(): string
    {
        return 'Kota';
    }

    protected function model(): string
    {
        return Kota::class;
    }

    protected function kolomKode(): ?string
    {
        return 'kode_kota';
    }

    protected function kolomNama(): string
    {
        return 'nama_kota';
    }

    protected function pakaiPenyedia(): bool
    {
        return false;
    }

    public function kolom(): array
    {
        return [
            'kode_kota' => [
                'judul' => 'Kode Kota', 'alias' => ['Kode Kabupaten', 'Kode'],
                'aturan' => ['string', 'max:255'], 'teks' => true,
                'keterangan' => 'Kode wilayah BPS (provinsi.kota). Dipakai untuk menghubungkan kecamatan.', 'contoh' => '63.71',
            ],
            'nama_kota' => [
                'judul' => 'Nama Kota', 'alias' => ['Kota', 'Nama Kabupaten', 'Kabupaten', 'Kota/Kabupaten', 'Nama'], 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Kota yang namanya sudah ada akan diperbarui.', 'contoh' => 'KOTA BANJARMASIN',
            ],
        ];
    }

    public function catatan(): array
    {
        return ['Data kota dipakai bersama oleh semua penyedia.'];
    }
}
