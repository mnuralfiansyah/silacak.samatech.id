<?php

namespace App\Imports\Master;

use App\Models\KategoriBarang;

class KategoriBarangImport extends ImportKodeNama
{
    public function nama(): string
    {
        return 'Kategori Barang';
    }

    protected function model(): string
    {
        return KategoriBarang::class;
    }

    protected function kolomKode(): ?string
    {
        return 'kode_kategori_barang';
    }

    protected function kolomNama(): string
    {
        return 'nama_kategori_barang';
    }

    public function kolom(): array
    {
        return [
            'kode_kategori_barang' => [
                'judul' => 'Kode Kategori', 'alias' => ['Kode Kategori Barang', 'Kode'],
                'aturan' => ['string', 'max:50'], 'teks' => true,
                'keterangan' => 'Opsional. Bila diisi, kategori dicocokkan lewat kode.', 'contoh' => 'SRG',
            ],
            'nama_kategori_barang' => [
                'judul' => 'Nama Kategori', 'alias' => ['Nama Kategori Barang', 'Kategori', 'Kategori Barang', 'Nama'], 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Kategori yang namanya sudah ada akan diperbarui.', 'contoh' => 'Seragam',
            ],
            'deskripsi' => [
                'judul' => 'Deskripsi', 'alias' => ['Keterangan'],
                'aturan' => ['string', 'max:1000'],
                'contoh' => 'Seragam sekolah harian',
            ],
        ];
    }
}
