<?php

namespace App\Imports\Master;

use App\Models\Ekspedisi;
use App\Models\Kurir;
use App\Models\User;

/**
 * Kurir dikenali lewat nomor WA (username login-nya). Kurir baru dibuatkan akun role kurir seperti
 * form Tambah Kurir: username = nomor WA format 62, password dari kolom Password atau, bila kosong,
 * sama dengan username. Ekspedisi harus sudah ada di penyedia user yang login.
 * Kurir yang sudah ada hanya diperbarui datanya; username dan password akunnya tidak diubah.
 */
class KurirImport extends ImportMaster
{
    /** @var array<string, list<Ekspedisi>> */
    private array $ekspedisiPerNama = [];

    /** @var array<string, Ekspedisi> */
    private array $ekspedisiPerKode = [];

    /** @var array<string, Kurir> */
    private array $kurirPerWa = [];

    public function nama(): string
    {
        return 'Kurir';
    }

    public function kolom(): array
    {
        return [
            'nama_kurir' => [
                'judul' => 'Nama Kurir', 'alias' => ['Kurir', 'Nama'], 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'contoh' => 'Budi Santoso',
            ],
            'no_wa' => [
                'judul' => 'No WA', 'alias' => ['No WhatsApp', 'WA', 'No HP', 'HP', 'Username'], 'wajib' => true,
                'aturan' => ['string', 'max:20', 'regex:/^[0-9]+$/'], 'teks' => true,
                'keterangan' => 'Jadi username login kurir (format 62). Kurir yang nomornya sudah ada akan diperbarui.', 'contoh' => '081298765432',
            ],
            'ekspedisi' => [
                'judul' => 'Ekspedisi', 'alias' => ['Nama Ekspedisi', 'Kode Ekspedisi'], 'wajib' => true,
                'aturan' => ['string', 'max:255'], 'referensi' => 'ekspedisi',
                'keterangan' => 'Nama atau kode ekspedisi yang sudah ada. Lihat sheet Referensi Ekspedisi.', 'contoh' => 'JNE Express',
            ],
            'alamat' => [
                'judul' => 'Alamat',
                'aturan' => ['string', 'max:1000'],
                'contoh' => 'Jl. Kayu Tangi No. 3',
            ],
            'password' => [
                'judul' => 'Password', 'alias' => ['Kata Sandi'],
                'aturan' => ['string', 'min:6', 'max:255'], 'teks' => true,
                'keterangan' => 'Hanya untuk kurir baru, minimal 6 karakter. Kosongkan untuk memakai nomor WA sebagai password.', 'contoh' => '',
            ],
        ];
    }

    public function referensi(): array
    {
        return [
            'ekspedisi' => [
                'judul' => 'Nama Ekspedisi',
                'nilai' => $this->lingkup(Ekspedisi::query())->orderBy('nama_ekspedisi')->pluck('nama_ekspedisi')->filter()->unique()->values()->all(),
            ],
        ];
    }

    public function catatan(): array
    {
        return ['Kurir baru dibuatkan akun login role kurir. Username = nomor WA (format 62); password dari kolom Password, atau sama dengan username bila kosong.'];
    }

    protected function siapkan(): void
    {
        foreach ($this->lingkup(Ekspedisi::query())->orderBy('id')->get() as $ekspedisi) {
            $this->ekspedisiPerNama[self::kunci($ekspedisi->nama_ekspedisi)][] = $ekspedisi;
            if (filled($ekspedisi->kode_ekspedisi)) {
                $this->ekspedisiPerKode[self::kunci($ekspedisi->kode_ekspedisi)] = $ekspedisi;
            }
        }

        foreach ($this->lingkup(Kurir::query())->orderBy('id')->get() as $kurir) {
            if (filled($kurir->no_wa)) {
                $this->kurirPerWa[$kurir->no_wa] ??= $kurir;
            }
        }
    }

    protected function rapikan(int $baris, array $data): array
    {
        if (isset($data['no_wa'])) {
            $data['no_wa'] = self::semuaNomor($data['no_wa'])[0] ?? $data['no_wa'];
        }

        return $data;
    }

    protected function simpan(int $baris, array $data): void
    {
        $nama = $data['nama_kurir'];
        $noWa = $data['no_wa'];

        $kunciEkspedisi = self::kunci($data['ekspedisi']);
        $ekspedisi = $this->ekspedisiPerKode[$kunciEkspedisi] ?? null;
        if (! $ekspedisi) {
            $calon = $this->ekspedisiPerNama[$kunciEkspedisi] ?? [];
            if (count($calon) !== 1) {
                $this->catat('gagal', $baris, $nama, count($calon) > 1
                    ? sprintf('Ada %d ekspedisi bernama "%s"; tulis kode ekspedisinya.', count($calon), $data['ekspedisi'])
                    : sprintf('Ekspedisi "%s" tidak ditemukan. Tambahkan dulu di menu Ekspedisi, atau pilih dari sheet Referensi Ekspedisi.', $data['ekspedisi']));

                return;
            }
            $ekspedisi = $calon[0];
        }

        $isi = [
            'nama_kurir' => $nama,
            'ekspedisi_id' => $ekspedisi->id,
            'alamat' => $data['alamat'] ?? null,
        ];

        if ($kurir = $this->kurirPerWa[$noWa] ?? null) {
            $this->perbarui($kurir, $isi, $baris, $nama);

            return;
        }

        // Sama seperti form Tambah Kurir: nomor tidak boleh dipakai kurir lain atau username user lain.
        if (Kurir::query()->where('no_wa', $noWa)->exists()) {
            $this->catat('gagal', $baris, $nama, "No WA {$noWa} sudah dipakai kurir lain.");

            return;
        }
        if (User::where('username', $noWa)->exists()) {
            $this->catat('gagal', $baris, $nama, "No WA {$noWa} sudah dipakai sebagai username user lain.");

            return;
        }

        $kurir = Kurir::create(array_filter($isi, fn ($v) => $v !== null) + [
            'no_wa' => $noWa,
            'penyedia_id' => $this->penyediaId(),
        ]);

        $akun = $this->buatAkun(
            $baris, $nama, $noWa, $data['password'] ?? $noWa, 'kurir', [],
            isset($data['password']) ? 'dari kolom Password' : 'sama dengan username'
        );
        $kurir->update(['user_id' => $akun?->id]);

        $this->kurirPerWa[$noWa] = $kurir;
        $this->catat('dibuat', $baris, $nama);
    }
}
