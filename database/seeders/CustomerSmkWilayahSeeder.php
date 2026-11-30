<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi kota_id dan kecamatan_id pada tabel customer SMK.
 *
 * Sumber: Rekap_SMK_Baju (4).xlsx, kolom "Kab/Kota" dan "Kecamatan",
 * dicocokkan ke tabel kota dan kecamatan. Fokus Kalimantan Timur
 * (kode wilayah diawali 64).
 *
 * TIDAK MEMAKAI ID LANGSUNG
 * Yang disimpan di array bawah adalah kode wilayah resmi (64.72.03), bukan
 * id. Id-nya dicari sendiri dari tabel kota dan kecamatan saat seeder jalan.
 * Alasannya: nama kecamatan banyak yang kembar antar provinsi - ada tiga
 * "Batu Ampar", dua "Sungai Pinang", dua "Simpang Empat" - jadi mencocokkan
 * lewat nama berisiko nyasar ke provinsi lain. Kode wilayah unik secara
 * nasional, dan kalau id di database berubah seeder ini tetap benar.
 *
 * AMAN DIJALANKAN BERULANG. Hanya UPDATE, tidak pernah INSERT atau DELETE.
 * Baris yang isinya sudah sama akan dilewati.
 *
 * Jalankan: php artisan db:seed --class=CustomerSmkWilayahSeeder
 */
class CustomerSmkWilayahSeeder extends Seeder
{
    private const TABLE = 'customers';

    private const TABEL_KOTA = 'kotas';

    private const TABEL_KECAMATAN = 'kecamatans';

    /** Cocokkan baris customer berdasarkan 'nama_customer' atau 'id'. */
    private const MATCH_BY = 'nama_customer';

    private const EXPECTED_COUNT = 207;

    /** Batalkan semua perubahan begitu ada yang tidak cocok. */
    private const STRICT = true;

    public function run(): void
    {
        $data = $this->data();

        if (count($data) !== self::EXPECTED_COUNT) {
            $this->command->error(sprintf(
                'Data di seeder ada %d baris, seharusnya %d.',
                count($data),
                self::EXPECTED_COUNT
            ));

            return;
        }

        $kota = DB::table(self::TABEL_KOTA)->pluck('id', 'kode_kota');
        $kecamatan = DB::table(self::TABEL_KECAMATAN)->pluck('id', 'kode_kecamatan');

        $error = [];

        foreach ($data as $row) {
            if (! isset($kota[$row['kode_kota']])) {
                $error[] = "{$row['nama_customer']}: kode kota {$row['kode_kota']} tidak ada di tabel "
                    . self::TABEL_KOTA;
            }

            if ($row['kode_kecamatan'] === null) {
                continue;
            }

            if (! isset($kecamatan[$row['kode_kecamatan']])) {
                $error[] = "{$row['nama_customer']}: kode kecamatan {$row['kode_kecamatan']} "
                    . 'tidak ada di tabel ' . self::TABEL_KECAMATAN;

                continue;
            }

            // Kecamatan harus benar-benar berada di dalam kotanya.
            // 64.72.03 harus berinduk ke 64.72, bukan ke kota lain.
            if (! str_starts_with($row['kode_kecamatan'], $row['kode_kota'] . '.')) {
                $error[] = "{$row['nama_customer']}: kecamatan {$row['kode_kecamatan']} "
                    . "bukan bagian dari kota {$row['kode_kota']}";
            }
        }

        if ($error) {
            $this->command->error('Kode wilayah bermasalah, tidak ada data yang diubah:');

            foreach ($error as $e) {
                $this->command->error('  - ' . $e);
            }

            return;
        }

        $missing = [];
        $ambiguous = [];

        foreach ($data as $row) {
            $found = $this->matcher($row)->count();

            if ($found === 0) {
                $missing[] = $row['nama_customer'];
            } elseif ($found > 1) {
                $ambiguous[] = $row['nama_customer'] . " ({$found} baris)";
            }
        }

        if ($missing) {
            $this->command->warn('Tidak ada di database: ' . implode(', ', $missing));
        }

        if ($ambiguous) {
            $this->command->warn('Cocok ke lebih dari satu baris: ' . implode(', ', $ambiguous));
        }

        if (($missing || $ambiguous) && self::STRICT) {
            $this->command->error('Dibatalkan, tidak ada data yang diubah.');

            return;
        }

        [$changed, $sama] = DB::transaction(function () use ($data, $kota, $kecamatan) {
            $changed = 0;
            $sama = 0;

            foreach ($data as $row) {
                $payload = [
                    'kota_id'      => $kota[$row['kode_kota']],
                    'kecamatan_id' => $row['kode_kecamatan'] === null
                        ? null
                        : $kecamatan[$row['kode_kecamatan']],
                ];

                // Jangan timpa kecamatan yang sudah diisi manual dengan null.
                if ($payload['kecamatan_id'] === null) {
                    unset($payload['kecamatan_id']);
                }

                $current = $this->matcher($row)->first(array_keys($payload));

                if ($current && $this->sudahSama($current, $payload)) {
                    $sama++;

                    continue;
                }

                $this->matcher($row)->update($payload + ['updated_at' => now()]);
                $changed++;
            }

            return [$changed, $sama];
        });

        $this->command->info("Diperbarui: {$changed} | sudah sesuai, dilewati: {$sama}");

        $kosong = DB::table(self::TABLE)
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('kota_id')->orWhereNull('kecamatan_id');
            })
            ->pluck('nama_customer')
            ->all();

        if ($kosong) {
            $this->command->warn('Kota atau kecamatan masih kosong di: ' . implode(', ', $kosong));
        } else {
            $this->command->info('Semua customer sudah punya kota dan kecamatan.');
        }
    }

    private function sudahSama(object $current, array $payload): bool
    {
        foreach ($payload as $kolom => $nilai) {
            if ((string) ($current->{$kolom} ?? '') !== (string) ($nilai ?? '')) {
                return false;
            }
        }

        return true;
    }

    private function matcher(array $row)
    {
        return self::MATCH_BY === 'id'
            ? DB::table(self::TABLE)->where('id', $row['id'])
            : DB::table(self::TABLE)->whereRaw('LOWER(nama_customer) = ?', [mb_strtolower($row['nama_customer'])]);
    }

    /**
     * @return array<int, array<string, string|int|null>>
     */
    private function data(): array
    {
        return [
            [
                'id'              => 1,
                'nama_customer'   => 'SMK AJI BAIDURI LOA JANAN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.03',  // Loa Janan
            ],
            [
                'id'              => 2,
                'nama_customer'   => 'SMK AL IKHLAS FIL QOLBI BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 3,
                'nama_customer'   => 'SMK AL-QURAN DAN DAKWAH ALAM',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.08',  // Kombeng (Kongbeng)
            ],
            [
                'id'              => 4,
                'nama_customer'   => 'SMK AYODYA MARTA KENOHAN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.09',  // Kenohan
            ],
            [
                'id'              => 5,
                'nama_customer'   => 'SMK BHAKTI LOA JANAN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.03',  // Loa Janan
            ],
            [
                'id'              => 6,
                'nama_customer'   => 'SMK BINA PRESTASI AMI BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 203,
                'nama_customer'   => 'SMK CENDEKIA AL-IZZAH',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 7,
                'nama_customer'   => 'SMK DARUL FALAH TENGGARONG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.06',  // Tenggarong
            ],
            [
                'id'              => 8,
                'nama_customer'   => 'SMK DIPONEGORO SAMBOJA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.13',  // Samboja (Semboja)
            ],
            [
                'id'              => 9,
                'nama_customer'   => 'SMK DUTA BANGSA SAMBOJA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.20',  // Samboja Barat
            ],
            [
                'id'              => 10,
                'nama_customer'   => 'SMK EL-FHALUY AL FAIZIN LOA KULU',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.02',  // Loa Kulu
            ],
            [
                'id'              => 11,
                'nama_customer'   => 'SMK GEOLOGI PERTAMBANGAN TENGGARONG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.06',  // Tenggarong
            ],
            [
                'id'              => 12,
                'nama_customer'   => 'SMK Gerbang Raja Tenggarong',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.16',  // Tenggarong Seberang
            ],
            [
                'id'              => 13,
                'nama_customer'   => 'SMK INNE DONGWHA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.01',  // Penajam
            ],
            [
                'id'              => 14,
                'nama_customer'   => 'SMK Integral Hidayatullah',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.07',  // Sambutan
            ],
            [
                'id'              => 15,
                'nama_customer'   => 'SMK JAYA KENCANA KOTA BANGUN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.08',  // Kota Bangun
            ],
            [
                'id'              => 16,
                'nama_customer'   => 'SMK KESEHATAN BUDI BAKTI TERING',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.19',  // Tering
            ],
            [
                'id'              => 17,
                'nama_customer'   => 'SMK KESEHATAN KARTINI',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.06',  // Melak
            ],
            [
                'id'              => 18,
                'nama_customer'   => 'SMK KETOPONG TENGGARONG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.06',  // Tenggarong
            ],
            [
                'id'              => 19,
                'nama_customer'   => 'SMK MIGAS INSAN KAMIL BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 20,
                'nama_customer'   => 'SMK MUHAMMADIYAH 2 PENAJAM PASER UTARA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.01',  // Penajam
            ],
            [
                'id'              => 21,
                'nama_customer'   => 'SMK MUHAMMADIYAH LOA JANAN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.03',  // Loa Janan
            ],
            [
                'id'              => 22,
                'nama_customer'   => 'SMK MUHAMMADIYAH LOA KULU',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.02',  // Loa Kulu
            ],
            [
                'id'              => 23,
                'nama_customer'   => 'SMK MUHAMMADIYAH LONGKALI',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.08',  // Long Kali
            ],
            [
                'id'              => 24,
                'nama_customer'   => 'SMK MUHAMMADIYAH MUARA BADAK',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.05',  // Muara Badak
            ],
            [
                'id'              => 25,
                'nama_customer'   => 'SMK MUHAMMADIYAH SANGA-SANGA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.15',  // Sanga Sanga
            ],
            [
                'id'              => 26,
                'nama_customer'   => 'SMK NASIONAL MUARA JAWA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.14',  // Muara Jawa
            ],
            [
                'id'              => 27,
                'nama_customer'   => 'SMK NEGERI 1 KEMBANG JANGGUT',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.10',  // Kembang Janggut
            ],
            [
                'id'              => 28,
                'nama_customer'   => 'SMK NEGERI 1 ANGGANA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.04',  // Anggana
            ],
            [
                'id'              => 29,
                'nama_customer'   => 'SMK NEGERI 1 KOTA BANGUN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.19',  // Kota Bangun Darat
            ],
            [
                'id'              => 30,
                'nama_customer'   => 'SMK NEGERI 1 LOA JANAN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.03',  // Loa Janan
            ],
            [
                'id'              => 31,
                'nama_customer'   => 'SMK NEGERI 1 MARANG KAYU',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.17',  // Marang Kayu
            ],
            [
                'id'              => 32,
                'nama_customer'   => 'SMK NEGERI 1 MUARA BADAK',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.05',  // Muara Badak
            ],
            [
                'id'              => 33,
                'nama_customer'   => 'SMK Negeri 1 Muara Jawa',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.14',  // Muara Jawa
            ],
            [
                'id'              => 34,
                'nama_customer'   => 'SMK NEGERI 1 MUARA KAMAN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.11',  // Muara Kaman
            ],
            [
                'id'              => 35,
                'nama_customer'   => 'SMK NEGERI 1 MUARA MUNTAI',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.01',  // Muara Muntai
            ],
            [
                'id'              => 36,
                'nama_customer'   => 'SMK Negeri 1 Rantau Pulung',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.14',  // Rantau Pulung
            ],
            [
                'id'              => 37,
                'nama_customer'   => 'SMK Negeri 1 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 38,
                'nama_customer'   => 'SMK NEGERI 1 SAMBOJA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.20',  // Samboja Barat
            ],
            [
                'id'              => 39,
                'nama_customer'   => 'SMK NEGERI 1 SANGA-SANGA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.15',  // Sanga Sanga
            ],
            [
                'id'              => 40,
                'nama_customer'   => 'SMK NEGERI 1 SEBULU',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.07',  // Sebulu
            ],
            [
                'id'              => 41,
                'nama_customer'   => 'SMK NEGERI 1 TENGGARONG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.06',  // Tenggarong
            ],
            [
                'id'              => 42,
                'nama_customer'   => 'SMK NEGERI 1 TENGGARONG SEBERANG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.16',  // Tenggarong Seberang
            ],
            [
                'id'              => 43,
                'nama_customer'   => 'SMK Negeri 10 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 44,
                'nama_customer'   => 'SMK Negeri 11 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.01',  // Palaran
            ],
            [
                'id'              => 45,
                'nama_customer'   => 'SMK Negeri 12 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.06',  // Sungai Kunjang
            ],
            [
                'id'              => 46,
                'nama_customer'   => 'SMK Negeri 14 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.10',  // Loa Janan Ilir
            ],
            [
                'id'              => 47,
                'nama_customer'   => 'SMK Negeri 15 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.06',  // Sungai Kunjang
            ],
            [
                'id'              => 48,
                'nama_customer'   => 'SMK Negeri 16 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 49,
                'nama_customer'   => 'SMK Negeri 17 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 50,
                'nama_customer'   => 'SMK Negeri 18 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 51,
                'nama_customer'   => 'SMK Negeri 19 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.01',  // Palaran
            ],
            [
                'id'              => 52,
                'nama_customer'   => 'SMK Negeri 2 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 53,
                'nama_customer'   => 'SMK Negeri 2 Sangkulirang',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.05',  // Sangkulirang
            ],
            [
                'id'              => 54,
                'nama_customer'   => 'SMK NEGERI 2 SEBULU',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.07',  // Sebulu
            ],
            [
                'id'              => 55,
                'nama_customer'   => 'SMK NEGERI 2 TENGGARONG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.06',  // Tenggarong
            ],
            [
                'id'              => 56,
                'nama_customer'   => 'SMK Negeri 20 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.07',  // Sambutan
            ],
            [
                'id'              => 57,
                'nama_customer'   => 'SMK NEGERI 3 PENAJAM PASER UTARA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.03',  // Babulu
            ],
            [
                'id'              => 58,
                'nama_customer'   => 'SMK Negeri 3 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 59,
                'nama_customer'   => 'SMK NEGERI 3 TENGGARONG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.06',  // Tenggarong
            ],
            [
                'id'              => 60,
                'nama_customer'   => 'SMK NEGERI 4 BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.02',  // Bontang Selatan
            ],
            [
                'id'              => 61,
                'nama_customer'   => 'SMK Negeri 4 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.09',  // Samarinda Kota
            ],
            [
                'id'              => 62,
                'nama_customer'   => 'SMK NEGERI 5 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.04',  // Segah
            ],
            [
                'id'              => 63,
                'nama_customer'   => 'SMK Negeri 5 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 64,
                'nama_customer'   => 'SMK NEGERI 6 PENAJAM PASER UTARA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.04',  // Sepaku
            ],
            [
                'id'              => 65,
                'nama_customer'   => 'SMK Negeri 6 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 66,
                'nama_customer'   => 'SMK Negeri 7 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.10',  // Tabalar
            ],
            [
                'id'              => 67,
                'nama_customer'   => 'SMK NEGERI 7 SAMARINDA',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.09',  // Samarinda Kota
            ],
            [
                'id'              => 68,
                'nama_customer'   => 'SMK NEGERI 8 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.02',  // Talisayan
            ],
            [
                'id'              => 69,
                'nama_customer'   => 'SMK Negeri 8 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.10',  // Loa Janan Ilir
            ],
            [
                'id'              => 70,
                'nama_customer'   => 'SMK Negeri 9 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 71,
                'nama_customer'   => 'SMK Negeri Pelayaran Kalimantan Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 205,
                'nama_customer'   => 'SMK Nusantara PPU',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.01',  // Penajam
            ],
            [
                'id'              => 72,
                'nama_customer'   => 'SMK PARTI LOA KULU',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.02',  // Loa Kulu
            ],
            [
                'id'              => 73,
                'nama_customer'   => 'SMK PERSADA BHAKTI BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.05',  // Balikpapan Selatan
            ],
            [
                'id'              => 74,
                'nama_customer'   => 'SMK PESISIR SAMBOJA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.13',  // Samboja (Semboja)
            ],
            [
                'id'              => 75,
                'nama_customer'   => 'SMK PRASETYA BUDI LUHUR MUARA JAWA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.14',  // Muara Jawa
            ],
            [
                'id'              => 76,
                'nama_customer'   => 'SMK PURWAJAYA LOA JANAN',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.03',  // Loa Janan
            ],
            [
                'id'              => 77,
                'nama_customer'   => 'SMK SINAR PANCASILA',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.06',  // Balikpapan Kota
            ],
            [
                'id'              => 78,
                'nama_customer'   => 'SMK SWASTA CAHAYA MULIA',
                'kode_kota'       => '64.11',  // Mahakam Ulu
                'kode_kecamatan'  => '64.11.01',  // Long Bagun
            ],
            [
                'id'              => 79,
                'nama_customer'   => 'SMK SWASTA PELITA MAHAKAM',
                'kode_kota'       => '64.11',  // Mahakam Ulu
                'kode_kecamatan'  => '64.11.02',  // Long Hubung
            ],
            [
                'id'              => 80,
                'nama_customer'   => 'SMK SYARIF HIDAYATULLAH MUARA BADAK',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.05',  // Muara Badak
            ],
            [
                'id'              => 81,
                'nama_customer'   => 'SMK TUNAS ETAM TENGGARONG SEBERANG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.16',  // Tenggarong Seberang
            ],
            [
                'id'              => 82,
                'nama_customer'   => 'SMK UTAMA AL-JABAL NUR SAMBOJA',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.13',  // Samboja (Semboja)
            ],
            [
                'id'              => 83,
                'nama_customer'   => 'SMK YP 17 TENGGARONG SEBERANG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.16',  // Tenggarong Seberang
            ],
            [
                'id'              => 84,
                'nama_customer'   => 'SMK YPK TENGGARONG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.06',  // Tenggarong
            ],
            [
                'id'              => 85,
                'nama_customer'   => 'SMK YPM DIPONEGORO TENGGARONG SEBERANG',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.16',  // Tenggarong Seberang
            ],
            [
                'id'              => 86,
                'nama_customer'   => 'SMK-SPP Negeri Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 87,
                'nama_customer'   => 'SMKN 1 BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.05',  // Balikpapan Selatan
            ],
            [
                'id'              => 88,
                'nama_customer'   => 'SMKN 1 BENGALON',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.09',  // Bengalon
            ],
            [
                'id'              => 89,
                'nama_customer'   => 'SMKN 1 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 90,
                'nama_customer'   => 'SMKN 1 BONGAN',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.12',  // Bongan
            ],
            [
                'id'              => 91,
                'nama_customer'   => 'SMKN 1 BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.01',  // Bontang Utara
            ],
            [
                'id'              => 92,
                'nama_customer'   => 'SMKN 1 KALIORANG',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.10',  // Kaliorang
            ],
            [
                'id'              => 93,
                'nama_customer'   => 'SMKN 1 KARANGAN',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.16',  // Karangan
            ],
            [
                'id'              => 94,
                'nama_customer'   => 'SMKN 1 KONGBENG',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.08',  // Kombeng (Kongbeng)
            ],
            [
                'id'              => 95,
                'nama_customer'   => 'SMKN 1 LINGGANG BIGUNG',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.15',  // Linggang Bigung
            ],
            [
                'id'              => 96,
                'nama_customer'   => 'SMKN 1 MOOK MANAAR BULATN',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.18',  // Mook Manaar Bulatn
            ],
            [
                'id'              => 97,
                'nama_customer'   => 'SMKN 1 MUARA BENGKAL',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.03',  // Muara Bengkal
            ],
            [
                'id'              => 98,
                'nama_customer'   => 'SMKN 1 MUARA WAHAU',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.02',  // Muara Wahau
            ],
            [
                'id'              => 99,
                'nama_customer'   => 'SMKN 1 PENAJAM PASER UTARA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.04',  // Sepaku
            ],
            [
                'id'              => 100,
                'nama_customer'   => 'SMKN 1 SANGATTA UTARA',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.04',  // Sangatta Utara
            ],
            [
                'id'              => 101,
                'nama_customer'   => 'SMKN 1 SANGKULIRANG',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.05',  // Sangkulirang
            ],
            [
                'id'              => 102,
                'nama_customer'   => 'SMKN 1 SENDAWAR',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.06',  // Melak
            ],
            [
                'id'              => 103,
                'nama_customer'   => 'SMKN 1 TANAH GROGOT',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.04',  // Tanah Grogot
            ],
            [
                'id'              => 104,
                'nama_customer'   => 'SMKN 1 TELEN',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.07',  // Telen
            ],
            [
                'id'              => 105,
                'nama_customer'   => 'SMKN 1 TERING',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.19',  // Tering
            ],
            [
                'id'              => 106,
                'nama_customer'   => 'SMKN 2 BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 107,
                'nama_customer'   => 'SMKN 2 BENGALON',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.09',  // Bengalon
            ],
            [
                'id'              => 108,
                'nama_customer'   => 'SMKN 2 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 109,
                'nama_customer'   => 'SMKN 2 BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.02',  // Bontang Selatan
            ],
            [
                'id'              => 110,
                'nama_customer'   => 'SMKN 2 PENAJAM PASER UTARA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.01',  // Penajam
            ],
            [
                'id'              => 111,
                'nama_customer'   => 'SMKN 2 SANGATTA UTARA',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.04',  // Sangatta Utara
            ],
            [
                'id'              => 112,
                'nama_customer'   => 'SMKN 2 SENDAWAR',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.07',  // Barong Tongkok
            ],
            [
                'id'              => 113,
                'nama_customer'   => 'SMKN 2 TANAH GROGOT',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.04',  // Tanah Grogot
            ],
            [
                'id'              => 114,
                'nama_customer'   => 'SMKN 3 BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.05',  // Balikpapan Selatan
            ],
            [
                'id'              => 115,
                'nama_customer'   => 'SMKN 3 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.07',  // Pulau Derawan
            ],
            [
                'id'              => 116,
                'nama_customer'   => 'SMKN 3 BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.03',  // Bontang Barat
            ],
            [
                'id'              => 204,
                'nama_customer'   => 'SMKN 3 SEBULU',
                'kode_kota'       => '64.02',  // Kutai Kartanegara
                'kode_kecamatan'  => '64.02.07',  // Sebulu
            ],
            [
                'id'              => 117,
                'nama_customer'   => 'SMKN 3 SENDAWAR',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.07',  // Barong Tongkok
            ],
            [
                'id'              => 118,
                'nama_customer'   => 'SMKN 3 TANAH GROGOT',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.04',  // Tanah Grogot
            ],
            [
                'id'              => 119,
                'nama_customer'   => 'SMKN 4 BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.05',  // Balikpapan Selatan
            ],
            [
                'id'              => 120,
                'nama_customer'   => 'SMKN 4 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.01',  // Kelay
            ],
            [
                'id'              => 121,
                'nama_customer'   => 'SMKN 4 PENAJAM PASER UTARA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.02',  // Waru
            ],
            [
                'id'              => 122,
                'nama_customer'   => 'SMKN 4 TANAH GROGOT',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.04',  // Tanah Grogot
            ],
            [
                'id'              => 123,
                'nama_customer'   => 'SMKN 5 BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.01',  // Balikpapan Timur
            ],
            [
                'id'              => 124,
                'nama_customer'   => 'SMKN 5 PENAJAM PASER UTARA',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.04',  // Sepaku
            ],
            [
                'id'              => 125,
                'nama_customer'   => 'SMKN 6 Balikpapan',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 126,
                'nama_customer'   => 'SMKN 6 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.06',  // Gunung Tabur
            ],
            [
                'id'              => 206,
                'nama_customer'   => 'SMKN 7 Balikpapan',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 207,
                'nama_customer'   => 'SMKN 8 Balikpapan',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // kecamatan kosong di file sumber
            ],
            [
                'id'              => 127,
                'nama_customer'   => 'SMKS ADZKIYA',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.01',  // Balikpapan Timur
            ],
            [
                'id'              => 128,
                'nama_customer'   => 'SMKS AIRLANGGA BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.04',  // Balikpapan Tengah
            ],
            [
                'id'              => 129,
                'nama_customer'   => 'SMKS Al Azhar Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.06',  // Sungai Kunjang
            ],
            [
                'id'              => 130,
                'nama_customer'   => 'SMKS AL FALAH QUEEN',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 131,
                'nama_customer'   => 'SMKS AL IKHLAS LONG KALI',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.08',  // Long Kali
            ],
            [
                'id'              => 132,
                'nama_customer'   => 'SMKS AL KAUTSAR BENGALON',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.09',  // Bengalon
            ],
            [
                'id'              => 133,
                'nama_customer'   => 'SMKS Al Khairiyah Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.09',  // Samarinda Kota
            ],
            [
                'id'              => 134,
                'nama_customer'   => 'SMKS AVE BUNGEN TANA',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.15',  // Linggang Bigung
            ],
            [
                'id'              => 135,
                'nama_customer'   => 'SMKS Cendana DDI Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.06',  // Sungai Kunjang
            ],
            [
                'id'              => 136,
                'nama_customer'   => 'SMKS CENDIKIA',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.01',  // Bontang Utara
            ],
            [
                'id'              => 137,
                'nama_customer'   => 'SMKS Darussalam Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 138,
                'nama_customer'   => 'SMKS DUTA BANGSA BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.01',  // Balikpapan Timur
            ],
            [
                'id'              => 139,
                'nama_customer'   => 'SMKS Farmasi Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.09',  // Samarinda Kota
            ],
            [
                'id'              => 140,
                'nama_customer'   => 'SMKS GALILEA',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.03',  // Bontang Barat
            ],
            [
                'id'              => 141,
                'nama_customer'   => 'SMKS HASANUDDIN SANGATTA SELATAN',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.12',  // Sangatta Selatan
            ],
            [
                'id'              => 142,
                'nama_customer'   => 'SMKS HIDAYATUL MUBTADIIN KONGBENG',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.08',  // Kombeng (Kongbeng)
            ],
            [
                'id'              => 143,
                'nama_customer'   => 'SMKS IBNU KHALDUN BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.02',  // Balikpapan Barat
            ],
            [
                'id'              => 144,
                'nama_customer'   => 'SMKS INSAN CEMERLANG',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 145,
                'nama_customer'   => 'SMKS INTEGRAL HIDAYATULLAH BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 146,
                'nama_customer'   => 'SMKS ISLAM NURUL HIKMAH',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.04',  // Sangatta Utara
            ],
            [
                'id'              => 147,
                'nama_customer'   => 'SMKS Istiqomah Muhammadiyah 4 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 148,
                'nama_customer'   => 'SMKS IT AL AQSHA BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.05',  // Balikpapan Selatan
            ],
            [
                'id'              => 149,
                'nama_customer'   => 'SMKS IT BANI ABDURRAHMAN',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.03',  // Bontang Barat
            ],
            [
                'id'              => 150,
                'nama_customer'   => 'SMKS IT Subulussalam',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.04',  // Samarinda Ilir
            ],
            [
                'id'              => 151,
                'nama_customer'   => 'SMKS Jamiatul Muttaqin',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.01',  // Palaran
            ],
            [
                'id'              => 152,
                'nama_customer'   => 'SMKS KARTIKA V 1 BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.06',  // Balikpapan Kota
            ],
            [
                'id'              => 153,
                'nama_customer'   => 'SMKS Katolik 2 WR. Soepratman',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.09',  // Samarinda Kota
            ],
            [
                'id'              => 154,
                'nama_customer'   => 'SMKS KERTANEGARA KUARO',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.05',  // Kuaro
            ],
            [
                'id'              => 155,
                'nama_customer'   => 'SMKS KESEHATAN AIRLANGGA',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.04',  // Balikpapan Tengah
            ],
            [
                'id'              => 156,
                'nama_customer'   => 'SMKS Kesehatan Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 157,
                'nama_customer'   => 'SMKS KUTIM CEMERLANG',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.13',  // Teluk Pandan
            ],
            [
                'id'              => 158,
                'nama_customer'   => 'SMKS MAARIF NU 01 BERAU',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 159,
                'nama_customer'   => 'SMKS MARITIM INDONESIA',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.02',  // Bontang Selatan
            ],
            [
                'id'              => 160,
                'nama_customer'   => 'SMKS Medika Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.05',  // Samarinda Utara
            ],
            [
                'id'              => 161,
                'nama_customer'   => 'SMKS Miftahul Ulum Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.07',  // Sambutan
            ],
            [
                'id'              => 162,
                'nama_customer'   => 'SMKS MUHAMADDIAH',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.03',  // Babulu
            ],
            [
                'id'              => 163,
                'nama_customer'   => 'SMKS MUHAMMADIYAH',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 164,
                'nama_customer'   => 'SMKS MUHAMMADIYAH 1 BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.04',  // Balikpapan Tengah
            ],
            [
                'id'              => 165,
                'nama_customer'   => 'SMKS Muhammadiyah 1 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.09',  // Samarinda Kota
            ],
            [
                'id'              => 166,
                'nama_customer'   => 'SMKS MUHAMMADIYAH 1 SANGATTA UTARA',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.04',  // Sangatta Utara
            ],
            [
                'id'              => 167,
                'nama_customer'   => 'SMKS Muhammadiyah 2 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 168,
                'nama_customer'   => 'SMKS Muhammadiyah 3 Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 169,
                'nama_customer'   => 'SMKS MUHAMMADIYAH BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.01',  // Bontang Utara
            ],
            [
                'id'              => 170,
                'nama_customer'   => 'SMKS MUHAMMADIYAH LONG IKIS',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.06',  // Long Ikis
            ],
            [
                'id'              => 171,
                'nama_customer'   => 'SMKS MUHAMMADIYAH SANGKULIRANG',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.05',  // Sangkulirang
            ],
            [
                'id'              => 172,
                'nama_customer'   => 'SMKS MULAWARMAN BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.04',  // Balikpapan Tengah
            ],
            [
                'id'              => 173,
                'nama_customer'   => 'SMKS Nabil Husein Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.06',  // Sungai Kunjang
            ],
            [
                'id'              => 174,
                'nama_customer'   => 'SMKS NAHDLATUL ULAMA BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.04',  // Balikpapan Tengah
            ],
            [
                'id'              => 175,
                'nama_customer'   => 'SMKS Nuri Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.08',  // Sungai Pinang
            ],
            [
                'id'              => 176,
                'nama_customer'   => 'SMKS NUSANTARA BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 177,
                'nama_customer'   => 'SMKS NUSANTARA MANDIRI',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.03',  // Bontang Barat
            ],
            [
                'id'              => 178,
                'nama_customer'   => 'SMKS PANCA DHARMA BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.06',  // Balikpapan Kota
            ],
            [
                'id'              => 179,
                'nama_customer'   => 'SMKS PANGERAN ANTASARI BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.06',  // Balikpapan Kota
            ],
            [
                'id'              => 180,
                'nama_customer'   => 'SMKS PELITA GAMA PENAJAM',
                'kode_kota'       => '64.09',  // Penajam Paser Utara
                'kode_kecamatan'  => '64.09.01',  // Penajam
            ],
            [
                'id'              => 181,
                'nama_customer'   => 'SMKS Pemuda Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 182,
                'nama_customer'   => 'SMKS PERAWAT SINGA GEWEH SANGATTA SELATAN',
                'kode_kota'       => '64.08',  // Kutai Timur
                'kode_kecamatan'  => '64.08.12',  // Sangatta Selatan
            ],
            [
                'id'              => 183,
                'nama_customer'   => 'SMKS PERTIWI BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.06',  // Balikpapan Kota
            ],
            [
                'id'              => 184,
                'nama_customer'   => 'SMKS PGRI 2 TANAH GROGOT',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.04',  // Tanah Grogot
            ],
            [
                'id'              => 185,
                'nama_customer'   => 'SMKS PGRI MUARA KOMAM',
                'kode_kota'       => '64.01',  // Paser
                'kode_kecamatan'  => '64.01.07',  // Muara Komam
            ],
            [
                'id'              => 186,
                'nama_customer'   => 'SMKS Plus Melati Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.10',  // Loa Janan Ilir
            ],
            [
                'id'              => 187,
                'nama_customer'   => 'SMKS PURNAMA 1 BARONG TONGKOK',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.07',  // Barong Tongkok
            ],
            [
                'id'              => 188,
                'nama_customer'   => 'SMKS PUTRA BANGSA BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.01',  // Bontang Utara
            ],
            [
                'id'              => 189,
                'nama_customer'   => 'SMKS SABILAL MUHTADIN BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.04',  // Balikpapan Tengah
            ],
            [
                'id'              => 190,
                'nama_customer'   => 'SMKS SEHAT PERSADA',
                'kode_kota'       => '64.03',  // Berau
                'kode_kecamatan'  => '64.03.05',  // Tanjung Redeb
            ],
            [
                'id'              => 191,
                'nama_customer'   => 'SMKS SETIA BUDI BALIKPAPAN',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.03',  // Balikpapan Utara
            ],
            [
                'id'              => 192,
                'nama_customer'   => 'SMKS SINAR ABADI MELAK',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.06',  // Melak
            ],
            [
                'id'              => 193,
                'nama_customer'   => 'SMKS SURYA MANDALA SENDAWAR',
                'kode_kota'       => '64.07',  // Kutai Barat
                'kode_kecamatan'  => '64.07.07',  // Barong Tongkok
            ],
            [
                'id'              => 194,
                'nama_customer'   => 'SMKS SYAICHONA CHOLIL',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.05',  // Balikpapan Selatan
            ],
            [
                'id'              => 195,
                'nama_customer'   => 'SMKS Terpadu Madina Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.08',  // Sungai Pinang
            ],
            [
                'id'              => 196,
                'nama_customer'   => 'SMKS TI Airlangga',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.03',  // Samarinda Ulu
            ],
            [
                'id'              => 197,
                'nama_customer'   => 'SMKS TI Labbaika',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.10',  // Loa Janan Ilir
            ],
            [
                'id'              => 198,
                'nama_customer'   => 'SMKS TI Pratama PGRI Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.08',  // Sungai Pinang
            ],
            [
                'id'              => 199,
                'nama_customer'   => 'SMKS TRI MITRA TELAGA SARI',
                'kode_kota'       => '64.71',  // Kota Balikpapan
                'kode_kecamatan'  => '64.71.06',  // Balikpapan Kota
            ],
            [
                'id'              => 200,
                'nama_customer'   => 'SMKS YKPP BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.02',  // Bontang Selatan
            ],
            [
                'id'              => 201,
                'nama_customer'   => 'SMKS YP RIGOMASI BONTANG',
                'kode_kota'       => '64.74',  // Kota Bontang
                'kode_kecamatan'  => '64.74.01',  // Bontang Utara
            ],
            [
                'id'              => 202,
                'nama_customer'   => 'SMKS YPS Samarinda',
                'kode_kota'       => '64.72',  // Kota Samarinda
                'kode_kecamatan'  => '64.72.08',  // Sungai Pinang
            ],        ];
    }
}