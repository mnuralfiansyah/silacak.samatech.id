<?php

namespace App\Imports\Master;

use App\Models\Ekspedisi;

class EkspedisiImport extends ImportKodeNama
{
    public function nama(): string
    {
        return 'Ekspedisi';
    }

    protected function model(): string
    {
        return Ekspedisi::class;
    }

    protected function kolomKode(): ?string
    {
        return 'kode_ekspedisi';
    }

    protected function kolomNama(): string
    {
        return 'nama_ekspedisi';
    }

    public function kolom(): array
    {
        return [
            'kode_ekspedisi' => [
                'judul' => 'Kode Ekspedisi', 'alias' => ['Kode'],
                'aturan' => ['string', 'max:255'], 'teks' => true,
                'keterangan' => 'Opsional, otomatis huruf besar. Bila diisi, ekspedisi dicocokkan lewat kode.', 'contoh' => 'JNE',
            ],
            'nama_ekspedisi' => [
                'judul' => 'Nama Ekspedisi', 'alias' => ['Ekspedisi', 'Nama'], 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Ekspedisi yang namanya sudah ada akan diperbarui.', 'contoh' => 'JNE Express',
            ],
            'no_wa' => [
                'judul' => 'No WA', 'alias' => ['No WhatsApp', 'WA', 'No HP', 'HP', 'Telepon'],
                'aturan' => ['string', 'max:20', 'regex:/^[0-9]+$/'], 'teks' => true,
                'keterangan' => 'Boleh 08xx atau 62xx; disimpan dalam format 62.', 'contoh' => '081234567890',
            ],
            'alamat' => [
                'judul' => 'Alamat',
                'aturan' => ['string', 'max:1000'],
                'contoh' => 'Jl. Gatot Subroto No. 5, Banjarmasin',
            ],
        ];
    }

    protected function rapikan(int $baris, array $data): array
    {
        if (isset($data['kode_ekspedisi'])) {
            $data['kode_ekspedisi'] = mb_strtoupper($data['kode_ekspedisi']);
        }

        return $this->rapikanNomor($baris, $data, 'no_wa');
    }
}
