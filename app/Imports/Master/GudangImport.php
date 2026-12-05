<?php

namespace App\Imports\Master;

use App\Models\Gudang;

class GudangImport extends ImportKodeNama
{
    public function nama(): string
    {
        return 'Gudang';
    }

    protected function model(): string
    {
        return Gudang::class;
    }

    protected function kolomNama(): string
    {
        return 'nama_gudang';
    }

    public function kolom(): array
    {
        return [
            'nama_gudang' => [
                'judul' => 'Nama Gudang', 'alias' => ['Gudang', 'Nama'], 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Gudang yang namanya sudah ada akan diperbarui.', 'contoh' => 'Gudang Utama',
            ],
            'deskripsi' => [
                'judul' => 'Deskripsi', 'alias' => ['Keterangan', 'Alamat'],
                'aturan' => ['string', 'max:1000'],
                'contoh' => 'Jl. Gatot Subroto No. 5, Banjarmasin',
            ],
        ];
    }
}
