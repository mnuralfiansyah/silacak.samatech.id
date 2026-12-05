<?php

namespace App\Imports\Master;

use App\Models\Vendor;

class VendorImport extends ImportKodeNama
{
    public function nama(): string
    {
        return 'Vendor';
    }

    protected function model(): string
    {
        return Vendor::class;
    }

    protected function kolomKode(): ?string
    {
        return 'kode_vendor';
    }

    protected function kolomNama(): string
    {
        return 'nama_vendor';
    }

    public function kolom(): array
    {
        return [
            'kode_vendor' => [
                'judul' => 'Kode Vendor', 'alias' => ['Kode'],
                'aturan' => ['string', 'max:255'], 'teks' => true,
                'keterangan' => 'Opsional. Bila diisi, vendor dicocokkan lewat kode.', 'contoh' => 'VND-001',
            ],
            'nama_vendor' => [
                'judul' => 'Nama Vendor', 'alias' => ['Vendor', 'Nama'], 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Vendor yang namanya sudah ada akan diperbarui.', 'contoh' => 'CV Maju Jaya',
            ],
            'no_wa' => [
                'judul' => 'No WA', 'alias' => ['No WhatsApp', 'WA', 'No HP', 'HP', 'Telepon'],
                'aturan' => ['string', 'max:20', 'regex:/^[0-9]+$/'], 'teks' => true,
                'keterangan' => 'Boleh 08xx atau 62xx; disimpan dalam format 62.', 'contoh' => '081234567890',
            ],
            'alamat' => [
                'judul' => 'Alamat',
                'aturan' => ['string', 'max:1000'],
                'contoh' => 'Jl. Ahmad Yani No. 1, Banjarmasin',
            ],
        ];
    }

    protected function rapikan(int $baris, array $data): array
    {
        return $this->rapikanNomor($baris, $data, 'no_wa');
    }
}
