<?php

namespace App\Imports\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Import master yang dikenali lewat kode dan/atau nama (vendor, ekspedisi, gudang, dst).
 *
 * Pencocokan dengan data yang sudah ada:
 *  - kode diisi: cari kode yang sama; kalau tidak ada, cari nama yang sama di data yang belum
 *    punya kode (jadi import bisa melengkapi kode); kalau tidak ada juga, buat baru.
 *  - kode kosong: cari nama yang sama. Bila ada lebih dari satu, baris gagal dan diminta mengisi kode.
 * Kode yang sudah dipakai data di luar penyedia user ini ditolak, seperti di form Tambah.
 */
abstract class ImportKodeNama extends ImportMaster
{
    /** @var array<string, Model> */
    private array $perKode = [];

    /** @var array<string, list<Model>> */
    private array $perNama = [];

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function kolomNama(): string;

    /** Null bila data ini tidak punya kode (misalnya gudang). */
    protected function kolomKode(): ?string
    {
        return null;
    }

    /** False untuk data bersama semua penyedia (kota, kecamatan). */
    protected function pakaiPenyedia(): bool
    {
        return true;
    }

    protected function query(): Builder
    {
        $query = ($this->model())::query();

        return $this->pakaiPenyedia() ? $this->lingkup($query) : $query;
    }

    protected function siapkan(): void
    {
        foreach ($this->query()->orderBy('id')->get() as $model) {
            $this->ingat($model);
        }
    }

    protected function simpan(int $baris, array $data): void
    {
        $kolomKode = $this->kolomKode();
        $kolomNama = $this->kolomNama();
        $nama = (string) $data[$kolomNama];
        $kode = $kolomKode ? ($data[$kolomKode] ?? null) : null;

        $ada = null;
        if ($kode !== null) {
            $ada = $this->perKode[self::kunci($kode)] ?? null;

            if (! $ada && $this->pakaiPenyedia() && ($this->model())::query()->where($kolomKode, $kode)->exists()) {
                $this->catat('gagal', $baris, $nama, sprintf('%s "%s" sudah dipakai data lain.', $this->kolom()[$kolomKode]['judul'], $kode));

                return;
            }
        }

        if (! $ada) {
            $calon = $this->perNama[self::kunci($nama)] ?? [];
            if ($kode !== null) {
                $calon = array_values(array_filter($calon, fn (Model $m) => blank($m->{$kolomKode})));
            }

            if (count($calon) > 1) {
                $pesan = $kolomKode
                    ? sprintf('Ada %d data bernama "%s"; isi kolom %s supaya bisa dibedakan.', count($calon), $nama, $this->kolom()[$kolomKode]['judul'])
                    : sprintf('Ada %d data bernama "%s"; perbaiki dulu data yang dobel.', count($calon), $nama);
                $this->catat('gagal', $baris, $nama, $pesan);

                return;
            }

            $ada = $calon[0] ?? null;
        }

        if ($ada) {
            // Nama hanya diganti bila memang berbeda, bukan sekadar beda huruf besar/spasi.
            if (self::kunci((string) $ada->{$kolomNama}) === self::kunci($nama)) {
                unset($data[$kolomNama]);
            }
            $this->perbarui($ada, $this->kolomTabel($data), $baris, $nama);
            $this->ingat($ada);

            return;
        }

        $model = new ($this->model());
        $model->fill(array_filter($this->kolomTabel($data), fn ($v) => $v !== null));
        if ($this->pakaiPenyedia()) {
            $model->penyedia_id = $this->penyediaId();
        }
        $model->save();

        $this->ingat($model);
        $this->catat('dibuat', $baris, $nama);
    }

    /** Kolom import yang memang kolom tabel. Turunan bisa menyaring kolom bantu. */
    protected function kolomTabel(array $data): array
    {
        return $data;
    }

    private function ingat(Model $model): void
    {
        $kolomKode = $this->kolomKode();
        if ($kolomKode && filled($model->{$kolomKode})) {
            $this->perKode[self::kunci((string) $model->{$kolomKode})] = $model;
        }

        $nama = self::kunci((string) $model->{$this->kolomNama()});
        if ($nama !== '' && ! in_array($model, $this->perNama[$nama] ?? [], true)) {
            $this->perNama[$nama][] = $model;
        }
    }

    /** Nomor WA pertama format 62; nomor lain diabaikan dengan peringatan. Bukan nomor dibiarkan untuk validasi. */
    protected function rapikanNomor(int $baris, array $data, string $kolom): array
    {
        if (! isset($data[$kolom])) {
            return $data;
        }

        $nomor = self::semuaNomor($data[$kolom]);
        if (count($nomor) > 1) {
            $this->catat('peringatan', $baris, $this->namaBaris($data), sprintf(
                '%s berisi %d nomor; yang disimpan %s.', $this->kolom()[$kolom]['judul'], count($nomor), $nomor[0]
            ));
        }
        $data[$kolom] = $nomor[0] ?? $data[$kolom];

        return $data;
    }
}
