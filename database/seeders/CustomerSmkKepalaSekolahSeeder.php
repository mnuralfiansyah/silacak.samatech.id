<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengisi data kepala sekolah SMK pada tabel customer.
 *
 * Sumber: Rekap_SMK_Baju (3).xlsx (sheet "Sheet2"), 207 sekolah.
 * Pengecualian: SMKN 8 Balikpapan dan SMK Negeri 4 Samarinda memakai data
 * dari file sebelumnya, karena di file terbaru nama kepala sekolah, nomor HP,
 * dan NIP-nya kosong.
 * Kolom yang diisi: npsn, nama_kepala_sekolah, nip_kepala_sekolah, alamat,
 * no_wa_kepala_sekolah.
 *
 * AMAN DIJALANKAN BERULANG. Hanya melakukan UPDATE, tidak pernah INSERT atau
 * DELETE. Baris yang isinya sudah sama persis akan dilewati sehingga
 * updated_at tidak ikut bergeser.
 *
 * PENCOCOKAN MEMAKAI NAMA, BUKAN ID
 * Data SMK dan data SLB sama-sama punya id mulai dari 1, jadi keduanya tidak
 * mungkin berada di tabel yang sama. Kalau seeder ini dijalankan di database
 * yang salah, pencocokan lewat id akan menempelkan data ke sekolah yang
 * keliru. Karena itu MATCH_BY default 'nama_customer'. Ubah ke 'id' hanya
 * kalau kamu sudah yakin tabelnya benar.
 *
 * NIP TIDAK DIISI SEMUA - INI DISENGAJA
 * Di file sumber ada 121 baris ber-NIP, tapi 42 di antaranya memakai NIP yang
 * sama dengan sekolah lain padahal nama kepala sekolahnya berbeda, dan 1 baris
 * NIP-nya rusak. Baris-baris itu dikosongkan dan diberi komentar, karena NIP
 * yang salah orang lebih berbahaya daripada kolom kosong. Yang terisi hanya 78
 * NIP yang unik dan strukturnya valid.
 *
 * Jalankan:
 *   php artisan migrate
 *   php artisan db:seed --class=CustomerSmkKepalaSekolahSeeder
 */
class CustomerSmkKepalaSekolahSeeder extends Seeder
{
    /** Ganti kalau nama tabelmu bukan ini. */
    private const TABLE = 'customers';

    /** Cocokkan baris berdasarkan 'nama_customer' atau 'id'. */
    private const MATCH_BY = 'nama_customer';

    /** Jumlah sekolah yang diharapkan. */
    private const EXPECTED_COUNT = 207;

    /** Jumlah NIP yang seharusnya terisi setelah penyaringan. */
    private const EXPECTED_NIP_COUNT = 97;

    /** Batalkan semua perubahan begitu ada ketidakcocokan. */
    private const STRICT = true;

    /** Set false kalau kolom npsn tidak mau ikut diisi. */
    private const FILL_NPSN = true;

    /**
     * NIP yang memang boleh dipakai lebih dari satu sekolah, karena kepala
     * sekolahnya orang yang sama dan merangkap. Sudah dikonfirmasi manual.
     * 198008192006041006 = Agus Prihanto, SMKN 6 dan SMKN 8 Balikpapan.
     */
    private const NIP_BOLEH_DOBEL = [
        '198008192006041006',
    ];

    private const NIP_COLUMN = 'nip_kepala_sekolah';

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

        $dupeIds   = $this->duplicates(array_column($data, 'id'));
        $dupeNames = $this->duplicates(array_map('mb_strtolower', array_column($data, 'nama_customer')));
        $dupeNpsn  = $this->duplicates(array_filter(array_column($data, 'npsn')));

        if ($dupeIds || $dupeNames || $dupeNpsn) {
            $this->command->error('Ada duplikat di data seeder. id: ' . implode(', ', $dupeIds)
                . ' | nama: ' . implode(', ', $dupeNames)
                . ' | npsn: ' . implode(', ', $dupeNpsn));

            return;
        }

        if (! $this->nipValid($data)) {
            return;
        }

        $nipAktif = Schema::hasColumn(self::TABLE, self::NIP_COLUMN);

        if (! $nipAktif) {
            $this->command->warn('Kolom ' . self::NIP_COLUMN . ' belum ada, NIP dilewati. '
                . 'Jalankan php artisan migrate lalu seed ulang.');
        }

        $npsnAktif = self::FILL_NPSN && Schema::hasColumn(self::TABLE, 'npsn');

        $dbCount = DB::table(self::TABLE)->whereNull('deleted_at')->count();

        if ($dbCount !== self::EXPECTED_COUNT) {
            $this->command->warn(sprintf(
                'Jumlah customer di database %d, sedangkan data seeder %d. '
                . 'Pastikan kamu tidak sedang menjalankan seeder SMK di database SLB.',
                $dbCount,
                self::EXPECTED_COUNT
            ));

            if (self::STRICT) {
                $this->command->error('Dibatalkan karena jumlah sekolah tidak sesuai.');

                return;
            }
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

        $extra = $this->extraInDatabase($data);

        if ($extra) {
            $this->command->warn('Ada di database tapi tidak ada di seeder: ' . implode(', ', $extra));
        }

        if (($missing || $ambiguous || $extra) && self::STRICT) {
            $this->command->error('Dibatalkan, tidak ada data yang diubah.');

            return;
        }

        [$changed, $sama] = DB::transaction(function () use ($data, $nipAktif, $npsnAktif) {
            $changed = 0;
            $sama = 0;

            foreach ($data as $row) {
                $payload = [
                    'nama_kepala_sekolah'  => $row['nama_kepala_sekolah'],
                    'alamat'               => $row['alamat'],
                    'no_wa_kepala_sekolah' => $row['no_wa_kepala_sekolah'],
                ];

                if ($npsnAktif) {
                    $payload['npsn'] = $row['npsn'];
                }

                // NIP yang dikosongkan karena bermasalah tidak menimpa isi
                // database, supaya perbaikan manual tidak terhapus.
                if ($nipAktif && $row['nip_kepala_sekolah'] !== null) {
                    $payload[self::NIP_COLUMN] = $row['nip_kepala_sekolah'];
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

        if ($nipAktif) {
            $kosong = count(array_filter($data, fn ($r) => $r['nip_kepala_sekolah'] === null));
            $this->command->info('NIP diisi: ' . self::EXPECTED_NIP_COUNT
                . " | dibiarkan kosong: {$kosong} (memang tanpa NIP di file sumber)");
        }

        $stillEmpty = DB::table(self::TABLE)
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('nama_kepala_sekolah')
                    ->orWhereNull('alamat')
                    ->orWhereNull('no_wa_kepala_sekolah');
            })
            ->pluck('nama_customer')
            ->all();

        if ($stillEmpty) {
            $this->command->warn('Masih ada kolom kosong di: ' . implode(', ', $stillEmpty));
        } else {
            $this->command->info('Nama kepala sekolah, alamat, dan no WA sudah lengkap semua.');
        }
    }

    /** NIP harus null atau 18 digit angka, unik, dan jumlahnya sesuai. */
    private function nipValid(array $data): bool
    {
        $error = [];
        $terisi = [];

        foreach ($data as $row) {
            $nip = $row['nip_kepala_sekolah'];

            if ($nip === null) {
                continue;
            }

            if (! preg_match('/^\d{18}$/', (string) $nip)) {
                $error[] = "{$row['nama_customer']}: NIP '{$nip}' harus 18 digit angka";

                continue;
            }

            $terisi[] = $nip;
        }

        $kembar = array_diff($this->duplicates($terisi), self::NIP_BOLEH_DOBEL);

        if ($kembar) {
            $error[] = 'NIP dipakai lebih dari satu orang: ' . implode(', ', $kembar);
        }

        if (count($terisi) !== self::EXPECTED_NIP_COUNT) {
            $error[] = sprintf(
                'NIP terisi %d baris, seharusnya %d.',
                count($terisi),
                self::EXPECTED_NIP_COUNT
            );
        }

        if ($error) {
            $this->command->error('Validasi NIP gagal, tidak ada data yang diubah:');

            foreach ($error as $e) {
                $this->command->error('  - ' . $e);
            }

            return false;
        }

        return true;
    }

    /** Bandingkan isi database dengan payload, apa adanya sebagai string. */
    private function sudahSama(object $current, array $payload): bool
    {
        foreach ($payload as $kolom => $nilai) {
            if ((string) ($current->{$kolom} ?? '') !== (string) ($nilai ?? '')) {
                return false;
            }
        }

        return true;
    }

    /** Query builder yang menunjuk ke satu baris customer. */
    private function matcher(array $row)
    {
        return self::MATCH_BY === 'id'
            ? DB::table(self::TABLE)->where('id', $row['id'])
            : DB::table(self::TABLE)->whereRaw('LOWER(nama_customer) = ?', [mb_strtolower($row['nama_customer'])]);
    }

    /** @return array<int, string> nama customer di DB yang tidak ada di seeder */
    private function extraInDatabase(array $data): array
    {
        $rows = DB::table(self::TABLE)->whereNull('deleted_at')->get(['id', 'nama_customer']);

        $keys = self::MATCH_BY === 'id'
            ? array_column($data, 'id')
            : array_map('mb_strtolower', array_column($data, 'nama_customer'));

        $extra = [];

        foreach ($rows as $r) {
            $key = self::MATCH_BY === 'id' ? (int) $r->id : mb_strtolower($r->nama_customer);

            if (! in_array($key, $keys, true)) {
                $extra[] = $r->nama_customer;
            }
        }

        return $extra;
    }

    /** @return array<int, mixed> nilai yang muncul lebih dari sekali */
    private function duplicates(array $values): array
    {
        return array_keys(array_filter(array_count_values(
            array_map('strval', $values)
        ), fn ($n) => $n > 1));
    }

    /**
     * @return array<int, array<string, string|int|null>>
     */
    private function data(): array
    {
        return [
            [
                'id'                    => 1,
                'nama_customer'         => 'SMK AJI BAIDURI LOA JANAN',
                'npsn'                  => '30405301',
                'nama_kepala_sekolah'   => 'Nasip Nashuri',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. Gerbang Dayaku Gg. Manggis',
                'no_wa_kepala_sekolah'  => '081347562851',
            ],
            [
                'id'                    => 2,
                'nama_customer'         => 'SMK AL IKHLAS FIL QOLBI BALIKPAPAN',
                'npsn'                  => '70000715',
                'nama_kepala_sekolah'   => 'Muhammad Bahrul Umam',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Wanayasa Km.10 RT.43',
                'no_wa_kepala_sekolah'  => '081996562250',
            ],
            [
                'id'                    => 3,
                'nama_customer'         => 'SMK AL-QURAN DAN DAKWAH ALAM',
                'npsn'                  => '69981642',
                'nama_kepala_sekolah'   => 'Efendi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jalan Menur',
                'no_wa_kepala_sekolah'  => '082279987497',
            ],
            [
                'id'                    => 4,
                'nama_customer'         => 'SMK AYODYA MARTA KENOHAN',
                'npsn'                  => '30407704',
                'nama_kepala_sekolah'   => 'Radjiman',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. TAMBAK RT. 3',
                'no_wa_kepala_sekolah'  => '081253110157',
            ],
            [
                'id'                    => 5,
                'nama_customer'         => 'SMK BHAKTI LOA JANAN',
                'npsn'                  => '30405302',
                'nama_kepala_sekolah'   => 'Sugianto',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. GERBANG DAYAKU',
                'no_wa_kepala_sekolah'  => '082251416597',
            ],
            [
                'id'                    => 6,
                'nama_customer'         => 'SMK BINA PRESTASI AMI BALIKPAPAN',
                'npsn'                  => '69894554',
                'nama_kepala_sekolah'   => 'Afifah Rizki Cahya Putri',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Telindung Jl Masjid Al-Kahfi RT 86',
                'no_wa_kepala_sekolah'  => '08566268113',
            ],
            [
                'id'                    => 203,
                'nama_customer'         => 'SMK CENDEKIA AL-IZZAH',
                'npsn'                  => '70040456',
                'nama_kepala_sekolah'   => 'HASAN ASYARI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL SEI WAIN KM 15 RT 033',
                'no_wa_kepala_sekolah'  => '082183295268',
            ],
            [
                'id'                    => 7,
                'nama_customer'         => 'SMK DARUL FALAH TENGGARONG',
                'npsn'                  => '30409890',
                'nama_kepala_sekolah'   => 'Aidil Purnomo',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. SEMERU GANG DARUL FALAH NO.04',
                'no_wa_kepala_sekolah'  => '081351264566',
            ],
            [
                'id'                    => 8,
                'nama_customer'         => 'SMK DIPONEGORO SAMBOJA',
                'npsn'                  => '30407742',
                'nama_kepala_sekolah'   => 'ASRI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. BALIKPAPAN HANDIL RT. 09',
                'no_wa_kepala_sekolah'  => '085345866288',
            ],
            [
                'id'                    => 9,
                'nama_customer'         => 'SMK DUTA BANGSA SAMBOJA',
                'npsn'                  => '30405784',
                'nama_kepala_sekolah'   => 'Hamdani',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. SOEKARNO HATTA KM. 39',
                'no_wa_kepala_sekolah'  => '081347212734',
            ],
            [
                'id'                    => 10,
                'nama_customer'         => 'SMK EL-FHALUY AL FAIZIN LOA KULU',
                'npsn'                  => '69902882',
                'nama_kepala_sekolah'   => 'Muhtarom, S.pd',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Poros 1 Dusun Tama Mulya RT 15 Jonggon Jaya, Loa Kulu',
                'no_wa_kepala_sekolah'  => '085652018907',
            ],
            [
                'id'                    => 11,
                'nama_customer'         => 'SMK GEOLOGI PERTAMBANGAN TENGGARONG',
                'npsn'                  => '30400227',
                'nama_kepala_sekolah'   => 'Amran',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MAWAR 3 NO. 27',
                'no_wa_kepala_sekolah'  => '083129340784',
            ],
            [
                'id'                    => 12,
                'nama_customer'         => 'SMK Gerbang Raja Tenggarong',
                'npsn'                  => '70009642',
                'nama_kepala_sekolah'   => 'Syamsuddin Mallala',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. AP. Mangkunegara, Gang. Cerri',
                'no_wa_kepala_sekolah'  => '08125579872',
            ],
            [
                'id'                    => 13,
                'nama_customer'         => 'SMK INNE DONGWHA',
                'npsn'                  => '30409868',
                'nama_kepala_sekolah'   => 'Pramana HS',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Tonny Koeswoyo No. 41 RT. XI Kel. Gersik',
                'no_wa_kepala_sekolah'  => '085257398888',
            ],
            [
                'id'                    => 14,
                'nama_customer'         => 'SMK Integral Hidayatullah',
                'npsn'                  => '69830684',
                'nama_kepala_sekolah'   => 'AGUS SUPRIYANTO S.H.I',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. Pembangunan RT.018 Kel. Makroman Kel Sambutan',
                'no_wa_kepala_sekolah'  => '085947234468',
            ],
            [
                'id'                    => 15,
                'nama_customer'         => 'SMK JAYA KENCANA KOTA BANGUN',
                'npsn'                  => '30405785',
                'nama_kepala_sekolah'   => 'Norsiah',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Moh. Siddiq Rt. 17',
                'no_wa_kepala_sekolah'  => '081255552528',
            ],
            [
                'id'                    => 16,
                'nama_customer'         => 'SMK KESEHATAN BUDI BAKTI TERING',
                'npsn'                  => '69815417',
                'nama_kepala_sekolah'   => 'Dalimansyah',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Tering Baru RT. III',
                'no_wa_kepala_sekolah'  => '085249562057',
            ],
            [
                'id'                    => 17,
                'nama_customer'         => 'SMK KESEHATAN KARTINI',
                'npsn'                  => '69947959',
                'nama_kepala_sekolah'   => 'Adlan Ghunawan',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. GAJAH MADA RT.19',
                'no_wa_kepala_sekolah'  => '082251117769',
            ],
            [
                'id'                    => 18,
                'nama_customer'         => 'SMK KETOPONG TENGGARONG',
                'npsn'                  => '30407390',
                'nama_kepala_sekolah'   => 'Ferry Rahman Hakim',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL.WOLTER MONGINSIDI NO.25',
                'no_wa_kepala_sekolah'  => '085250509128',
            ],
            [
                'id'                    => 19,
                'nama_customer'         => 'SMK MIGAS INSAN KAMIL BALIKPAPAN',
                'npsn'                  => '69982415',
                'nama_kepala_sekolah'   => 'Abdul Karim',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Ksatrian KM.8 RT.38 Kel. Graha Indah Balikpapan',
                'no_wa_kepala_sekolah'  => '085652001223',
            ],
            [
                'id'                    => 20,
                'nama_customer'         => 'SMK MUHAMMADIYAH 2 PENAJAM PASER UTARA',
                'npsn'                  => '69946738',
                'nama_kepala_sekolah'   => 'Nasruddin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Provinsi Km. 2,5 Kel. Penajam',
                'no_wa_kepala_sekolah'  => '085754978466',
            ],
            [
                'id'                    => 21,
                'nama_customer'         => 'SMK MUHAMMADIYAH LOA JANAN',
                'npsn'                  => '30405299',
                'nama_kepala_sekolah'   => 'Nur Alim',
                'nip_kepala_sekolah'    => '197509042008011019',
                'alamat'                => 'JL. EX. PT. HIMA KAMPUNG JAWA',
                'no_wa_kepala_sekolah'  => '082251542966',
            ],
            [
                'id'                    => 22,
                'nama_customer'         => 'SMK MUHAMMADIYAH LOA KULU',
                'npsn'                  => '30400228',
                'nama_kepala_sekolah'   => 'Moch. Arifin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JALAN MUHAMMADIYAH',
                'no_wa_kepala_sekolah'  => '085250389898',
            ],
            [
                'id'                    => 23,
                'nama_customer'         => 'SMK MUHAMMADIYAH LONGKALI',
                'npsn'                  => '30408004',
                'nama_kepala_sekolah'   => 'SULAEMAN HABIBI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jln. Abdullah jahi RT 02',
                'no_wa_kepala_sekolah'  => '082255977693',
            ],
            [
                'id'                    => 24,
                'nama_customer'         => 'SMK MUHAMMADIYAH MUARA BADAK',
                'npsn'                  => '69860520',
                'nama_kepala_sekolah'   => 'Hamzah',
                'nip_kepala_sekolah'    => '197908172024211007',
                'alamat'                => 'JL. K.H AHMAD DAHLAN RT 29',
                'no_wa_kepala_sekolah'  => '081347725114',
            ],
            [
                'id'                    => 25,
                'nama_customer'         => 'SMK MUHAMMADIYAH SANGA-SANGA',
                'npsn'                  => '30405303',
                'nama_kepala_sekolah'   => 'Mursidi',
                'nip_kepala_sekolah'    => '196606071992041001',
                'alamat'                => 'JL. SYAHRIL DAHLAN D IV',
                'no_wa_kepala_sekolah'  => '081346566294',
            ],
            [
                'id'                    => 26,
                'nama_customer'         => 'SMK NASIONAL MUARA JAWA',
                'npsn'                  => '30405305',
                'nama_kepala_sekolah'   => 'Japar Siddik',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MOCH. HATTA KM. 3 NO. 12',
                'no_wa_kepala_sekolah'  => '085246044434',
            ],
            [
                'id'                    => 27,
                'nama_customer'         => 'SMK NEGERI 1 KEMBANG JANGGUT',
                'npsn'                  => '69948487',
                'nama_kepala_sekolah'   => 'Tarsono',
                'nip_kepala_sekolah'    => '198503152022211028',
                'alamat'                => 'JL. ISKANDAR NO.01 RT.07',
                'no_wa_kepala_sekolah'  => '082250656860',
            ],
            [
                'id'                    => 28,
                'nama_customer'         => 'SMK NEGERI 1 ANGGANA',
                'npsn'                  => '69896955',
                'nama_kepala_sekolah'   => 'Hadi Krismanto',
                'nip_kepala_sekolah'    => '198301122009031001',
                'alamat'                => 'JL. HANDIL SOPPENG',
                'no_wa_kepala_sekolah'  => '087878920565',
            ],
            [
                'id'                    => 29,
                'nama_customer'         => 'SMK NEGERI 1 KOTA BANGUN',
                'npsn'                  => '30405763',
                'nama_kepala_sekolah'   => 'Nurpitasari Handayani',
                'nip_kepala_sekolah'    => '198207312010012009',
                'alamat'                => 'Jl. Poros Samarinda-Melak No. 46 RT. 01 Ds. Kota Bangun I',
                'no_wa_kepala_sekolah'  => '081545902822',
            ],
            [
                'id'                    => 30,
                'nama_customer'         => 'SMK NEGERI 1 LOA JANAN',
                'npsn'                  => '30405790',
                'nama_kepala_sekolah'   => 'Mursalim Lacci',
                'nip_kepala_sekolah'    => '196908161997031008',
                'alamat'                => 'JL. SOEKARNO-HATTA KM 17',
                'no_wa_kepala_sekolah'  => '082159703639',
            ],
            [
                'id'                    => 31,
                'nama_customer'         => 'SMK NEGERI 1 MARANG KAYU',
                'npsn'                  => '30407781',
                'nama_kepala_sekolah'   => 'Sugianto',
                'nip_kepala_sekolah'    => '197704162009041001',
                'alamat'                => 'JL. BATU MENETES RT. 17',
                'no_wa_kepala_sekolah'  => '081253676449',
            ],
            [
                'id'                    => 32,
                'nama_customer'         => 'SMK NEGERI 1 MUARA BADAK',
                'npsn'                  => '30407401',
                'nama_kepala_sekolah'   => 'Syifa\' Hanum Budiawati',
                'nip_kepala_sekolah'    => '197806032005022005',
                'alamat'                => 'Jl. Poros Muara Badak - Samarinda RT. 32 Dusun Palacari',
                'no_wa_kepala_sekolah'  => '085387123002',
            ],
            [
                'id'                    => 33,
                'nama_customer'         => 'SMK Negeri 1 Muara Jawa',
                'npsn'                  => '69965682',
                'nama_kepala_sekolah'   => 'Subali',
                'nip_kepala_sekolah'    => '197712312008011094',
                'alamat'                => 'Jalan Poros Sanga-sanga Handil Dondang Muara Jawa',
                'no_wa_kepala_sekolah'  => '081350970720',
            ],
            [
                'id'                    => 34,
                'nama_customer'         => 'SMK NEGERI 1 MUARA KAMAN',
                'npsn'                  => '69952374',
                'nama_kepala_sekolah'   => 'Masri.',
                'nip_kepala_sekolah'    => '196812011995121002',
                'alamat'                => 'JL. SAIDI NO 01 RT 005',
                'no_wa_kepala_sekolah'  => '082253719387',
            ],
            [
                'id'                    => 35,
                'nama_customer'         => 'SMK NEGERI 1 MUARA MUNTAI',
                'npsn'                  => '30405791',
                'nama_kepala_sekolah'   => 'MT. Sahiruddin, S.Pd',
                'nip_kepala_sekolah'    => '197402012001121003',
                'alamat'                => 'JL. GERBANG DAYAKU RT. 06',
                'no_wa_kepala_sekolah'  => '08125510950',
            ],
            [
                'id'                    => 36,
                'nama_customer'         => 'SMK Negeri 1 Rantau Pulung',
                'npsn'                  => '69896293',
                'nama_kepala_sekolah'   => 'Khusnul Wardan',
                'nip_kepala_sekolah'    => '197605102009031004',
                'alamat'                => 'Jalan Pendidikan Nomor 01',
                'no_wa_kepala_sekolah'  => '085250058164',
            ],
            [
                'id'                    => 37,
                'nama_customer'         => 'SMK Negeri 1 Samarinda',
                'npsn'                  => '30401089',
                'nama_kepala_sekolah'   => 'Mustaqorobin',
                'nip_kepala_sekolah'    => '196605271993031005',
                'alamat'                => 'Jl. Pahlawan No. 4',
                'no_wa_kepala_sekolah'  => '081346335840',
            ],
            [
                'id'                    => 38,
                'nama_customer'         => 'SMK NEGERI 1 SAMBOJA',
                'npsn'                  => '30407768',
                'nama_kepala_sekolah'   => 'MOHAMAD ARIFIN',
                'nip_kepala_sekolah'    => '197303232006041020',
                'alamat'                => 'JL. SALOK API DARAT RT. 08',
                'no_wa_kepala_sekolah'  => '08115423757',
            ],
            [
                'id'                    => 39,
                'nama_customer'         => 'SMK NEGERI 1 SANGA-SANGA',
                'npsn'                  => '30400229',
                'nama_kepala_sekolah'   => 'Sumaryani',
                'nip_kepala_sekolah'    => '198212012008012016',
                'alamat'                => 'JL. Ahmad Yani',
                'no_wa_kepala_sekolah'  => '081241846692',
            ],
            [
                'id'                    => 40,
                'nama_customer'         => 'SMK NEGERI 1 SEBULU',
                'npsn'                  => '30407760',
                'nama_kepala_sekolah'   => 'Herjan',
                'nip_kepala_sekolah'    => '197605152003121008',
                'alamat'                => 'JL. KI HAJAR DEWANTARA RT. 07',
                'no_wa_kepala_sekolah'  => '085246753625',
            ],
            [
                'id'                    => 41,
                'nama_customer'         => 'SMK NEGERI 1 TENGGARONG',
                'npsn'                  => '30405294',
                'nama_kepala_sekolah'   => 'Nani Titi Sari',
                'nip_kepala_sekolah'    => '197005221997022002',
                'alamat'                => 'JL. KH. AHMAD DAHLAN NO. 49',
                'no_wa_kepala_sekolah'  => '08125823904',
            ],
            [
                'id'                    => 42,
                'nama_customer'         => 'SMK NEGERI 1 TENGGARONG SEBERANG',
                'npsn'                  => '69902881',
                'nama_kepala_sekolah'   => 'Heri Kustinawangsih',
                'nip_kepala_sekolah'    => '197112091998032008',
                'alamat'                => 'Jl. Hermansyah RT. 6',
                'no_wa_kepala_sekolah'  => '081253089274',
            ],
            [
                'id'                    => 43,
                'nama_customer'         => 'SMK Negeri 10 Samarinda',
                'npsn'                  => '30404272',
                'nama_kepala_sekolah'   => 'Maryono',
                'nip_kepala_sekolah'    => '197208042006041014',
                'alamat'                => 'Jl. Samarinda-Bontang KM. 21 RT. 25',
                'no_wa_kepala_sekolah'  => '082351576767',
            ],
            [
                'id'                    => 44,
                'nama_customer'         => 'SMK Negeri 11 Samarinda',
                'npsn'                  => '30405661',
                'nama_kepala_sekolah'   => 'Elis Suriyana',
                'nip_kepala_sekolah'    => '198208182005022003',
                'alamat'                => 'Jl. Solo 3 RT.19 Blok.B',
                'no_wa_kepala_sekolah'  => '08125468815',
            ],
            [
                'id'                    => 45,
                'nama_customer'         => 'SMK Negeri 12 Samarinda',
                'npsn'                  => '30403015',
                'nama_kepala_sekolah'   => 'Priyanto',
                'nip_kepala_sekolah'    => '196808021997021005',
                'alamat'                => 'Jl. Ekonomi No.69 Rt.11',
                'no_wa_kepala_sekolah'  => '081347449555',
            ],
            [
                'id'                    => 46,
                'nama_customer'         => 'SMK Negeri 14 Samarinda',
                'npsn'                  => '30404273',
                'nama_kepala_sekolah'   => 'Muhammad Iman Mustafa',
                'nip_kepala_sekolah'    => '197802272008031001',
                'alamat'                => 'Jl. H.A.M. M. Rifaddin',
                'no_wa_kepala_sekolah'  => '08115800501',
            ],
            [
                'id'                    => 47,
                'nama_customer'         => 'SMK Negeri 15 Samarinda',
                'npsn'                  => '30404135',
                'nama_kepala_sekolah'   => 'Yuli Agustina',
                'nip_kepala_sekolah'    => '197812032008012018',
                'alamat'                => 'Jl. Ir. H. Nusyirwan Ismail, M.Si',
                'no_wa_kepala_sekolah'  => '08125560769',
            ],
            [
                'id'                    => 48,
                'nama_customer'         => 'SMK Negeri 16 Samarinda',
                'npsn'                  => '30406108',
                'nama_kepala_sekolah'   => 'Indo Saka Hidayani',
                'nip_kepala_sekolah'    => '198001072005022004',
                'alamat'                => 'Jl. Bengkuring Raya 2 Perumnas Bengkuring Sempaja Timur',
                'no_wa_kepala_sekolah'  => '081253973973',
            ],
            [
                'id'                    => 49,
                'nama_customer'         => 'SMK Negeri 17 Samarinda',
                'npsn'                  => '30405706',
                'nama_kepala_sekolah'   => 'Winda Sutati',
                'nip_kepala_sekolah'    => '197704092009032001',
                'alamat'                => 'Jl. Kadrie Oening Rt. 17',
                'no_wa_kepala_sekolah'  => '08125363292',
            ],
            [
                'id'                    => 50,
                'nama_customer'         => 'SMK Negeri 18 Samarinda',
                'npsn'                  => '30405704',
                'nama_kepala_sekolah'   => 'Celiyani',
                'nip_kepala_sekolah'    => '197203272006042021',
                'alamat'                => 'Jl. Karya Bakti, Purwodadi RT. 44, Kelurahan Lempake, Kecamatan Samarinda Utara',
                'no_wa_kepala_sekolah'  => '082159706005',
            ],
            [
                'id'                    => 51,
                'nama_customer'         => 'SMK Negeri 19 Samarinda',
                'npsn'                  => '30405655',
                'nama_kepala_sekolah'   => 'Fajri Syamsirani',
                'nip_kepala_sekolah'    => '198507082010011018',
                'alamat'                => 'Jl. Telaga Sari RT.46 Blok F Palaran',
                'no_wa_kepala_sekolah'  => '082350407920',
            ],
            [
                'id'                    => 52,
                'nama_customer'         => 'SMK Negeri 2 Samarinda',
                'npsn'                  => '30401081',
                'nama_kepala_sekolah'   => 'Zainul Muttaqin',
                'nip_kepala_sekolah'    => '197102022006041015',
                'alamat'                => 'Jl. A. Wahab Syahranie',
                'no_wa_kepala_sekolah'  => '082254542276',
            ],
            [
                'id'                    => 53,
                'nama_customer'         => 'SMK Negeri 2 Sangkulirang',
                'npsn'                  => '69896298',
                'nama_kepala_sekolah'   => 'Maryatul Isneaniah',
                'nip_kepala_sekolah'    => '197503172010012005',
                'alamat'                => 'Jalan Ahmad Yani',
                'no_wa_kepala_sekolah'  => '081346530146',
            ],
            [
                'id'                    => 54,
                'nama_customer'         => 'SMK NEGERI 2 SEBULU',
                'npsn'                  => '69947408',
                'nama_kepala_sekolah'   => 'Agustinus',
                'nip_kepala_sekolah'    => '197409022000031005',
                'alamat'                => 'JL. PANGERAN ANTASARI, Rt. 20',
                'no_wa_kepala_sekolah'  => '085186682974',
            ],
            [
                'id'                    => 55,
                'nama_customer'         => 'SMK NEGERI 2 TENGGARONG',
                'npsn'                  => '30400230',
                'nama_kepala_sekolah'   => 'Titik Aida',
                'nip_kepala_sekolah'    => '197008151997032007',
                'alamat'                => 'JL. KH. AHMAD DAHLAN NO. 50',
                'no_wa_kepala_sekolah'  => '081351833158',
            ],
            [
                'id'                    => 56,
                'nama_customer'         => 'SMK Negeri 20 Samarinda',
                'npsn'                  => '30404180',
                'nama_kepala_sekolah'   => 'Sri Hartono',
                'nip_kepala_sekolah'    => '196908202000121004',
                'alamat'                => 'Jl. Tatako No.105 RT.24 Kel. Sungai Kapih',
                'no_wa_kepala_sekolah'  => '081347061970',
            ],
            [
                'id'                    => 57,
                'nama_customer'         => 'SMK NEGERI 3 PENAJAM PASER UTARA',
                'npsn'                  => '30405701',
                'nama_kepala_sekolah'   => 'Surifuddin',
                'nip_kepala_sekolah'    => '197312042005021003',
                'alamat'                => 'JL. NEGARA KM 47',
                'no_wa_kepala_sekolah'  => '081253368273',
            ],
            [
                'id'                    => 58,
                'nama_customer'         => 'SMK Negeri 3 Samarinda',
                'npsn'                  => '30401080',
                'nama_kepala_sekolah'   => 'Elis Susiana',
                'nip_kepala_sekolah'    => '197712062002122005',
                'alamat'                => 'Jl. KH. Wahid Hasyim No. 76',
                'no_wa_kepala_sekolah'  => '085246377977',
            ],
            [
                'id'                    => 59,
                'nama_customer'         => 'SMK NEGERI 3 TENGGARONG',
                'npsn'                  => '30405297',
                'nama_kepala_sekolah'   => 'Rachmad Anwar',
                'nip_kepala_sekolah'    => '198212242010011006',
                'alamat'                => 'JL. RING ROAD KM. 6',
                'no_wa_kepala_sekolah'  => '08125577322',
            ],
            [
                'id'                    => 60,
                'nama_customer'         => 'SMK NEGERI 4 BONTANG',
                'npsn'                  => '69979057',
                'nama_kepala_sekolah'   => 'Muhammad Yunani',
                'nip_kepala_sekolah'    => '197508032003121005',
                'alamat'                => 'Jl. Karya Bakti',
                'no_wa_kepala_sekolah'  => '085252262833',
            ],
            [
                'id'                    => 61,
                'nama_customer'         => 'SMK Negeri 4 Samarinda',
                'npsn'                  => '30401079',
                'nama_kepala_sekolah'   => 'Iwan Kurniawan',  // data lama dipakai (baris ini kosong di excel terbaru)
                'nip_kepala_sekolah'    => '198202122008011016',  // data lama dipakai (baris ini kosong di excel terbaru)
                'alamat'                => 'Jl. Kyai Haji Ahmad Dahlan No.04',
                'no_wa_kepala_sekolah'  => '0895366810456',  // data lama dipakai (baris ini kosong di excel terbaru)
            ],
            [
                'id'                    => 62,
                'nama_customer'         => 'SMK NEGERI 5 BERAU',
                'npsn'                  => '30407732',
                'nama_kepala_sekolah'   => 'Usman',
                'nip_kepala_sekolah'    => '197302132005021002',
                'alamat'                => 'JL. Pendidikan, Gunung Sari RT. 1',
                'no_wa_kepala_sekolah'  => '082152321002',
            ],
            [
                'id'                    => 63,
                'nama_customer'         => 'SMK Negeri 5 Samarinda',
                'npsn'                  => '30401071',
                'nama_kepala_sekolah'   => 'Rini Nur Hidayati',
                'nip_kepala_sekolah'    => '198009152006042032',
                'alamat'                => 'Jl. KH. Wahid Hasyim No. 75 RT. 08',
                'no_wa_kepala_sekolah'  => '085391264900',
            ],
            [
                'id'                    => 64,
                'nama_customer'         => 'SMK NEGERI 6 PENAJAM PASER UTARA',
                'npsn'                  => '69816342',
                'nama_kepala_sekolah'   => 'Widodo',
                'nip_kepala_sekolah'    => '197707242005011008',
                'alamat'                => 'Jl Samboja - Sepaku KM 18 Semoi Dua',
                'no_wa_kepala_sekolah'  => '085250228187',
            ],
            [
                'id'                    => 65,
                'nama_customer'         => 'SMK Negeri 6 Samarinda',
                'npsn'                  => '30401072',
                'nama_kepala_sekolah'   => 'Muhammad Adnan',
                'nip_kepala_sekolah'    => '197605132000121002',
                'alamat'                => 'Jl. Batu Cermin No.40',
                'no_wa_kepala_sekolah'  => '081380297175',
            ],
            [
                'id'                    => 66,
                'nama_customer'         => 'SMK Negeri 7 BERAU',
                'npsn'                  => '69728695',
                'nama_kepala_sekolah'   => 'Sri Wening Wijayanti',
                'nip_kepala_sekolah'    => '197610142007012013',
                'alamat'                => 'Jl. Pendidikan',
                'no_wa_kepala_sekolah'  => '081346324511',
            ],
            [
                'id'                    => 67,
                'nama_customer'         => 'SMK NEGERI 7 SAMARINDA',
                'npsn'                  => '30403017',
                'nama_kepala_sekolah'   => 'Anda Supanda',
                'nip_kepala_sekolah'    => '197505201998021001',
                'alamat'                => 'Jl. Aminah Syukur No. 82',
                'no_wa_kepala_sekolah'  => '081287914914',
            ],
            [
                'id'                    => 68,
                'nama_customer'         => 'SMK NEGERI 8 BERAU',
                'npsn'                  => '69786488',
                'nama_kepala_sekolah'   => 'Sutrisno',
                'nip_kepala_sekolah'    => '197409082006041004',
                'alamat'                => 'Jl. Poros Bumi Jaya',
                'no_wa_kepala_sekolah'  => '085247562997',
            ],
            [
                'id'                    => 69,
                'nama_customer'         => 'SMK Negeri 8 Samarinda',
                'npsn'                  => '30404138',
                'nama_kepala_sekolah'   => 'Hamsiah',
                'nip_kepala_sekolah'    => '197907012008012023',
                'alamat'                => 'Jl. Syahranie Dahlan RT. 35',
                'no_wa_kepala_sekolah'  => '082250319632',
            ],
            [
                'id'                    => 70,
                'nama_customer'         => 'SMK Negeri 9 Samarinda',
                'npsn'                  => '30404605',
                'nama_kepala_sekolah'   => 'Mira Sartika',
                'nip_kepala_sekolah'    => '198302012005022001',
                'alamat'                => 'Jl. Piano No. 33',
                'no_wa_kepala_sekolah'  => '08125353296',
            ],
            [
                'id'                    => 71,
                'nama_customer'         => 'SMK Negeri Pelayaran Kalimantan Samarinda',
                'npsn'                  => '30405731',
                'nama_kepala_sekolah'   => 'Budi Setiarto',
                'nip_kepala_sekolah'    => '196809091996011002',
                'alamat'                => 'Jl. Batu Cermin No.38',
                'no_wa_kepala_sekolah'  => '085250389205',
            ],
            [
                'id'                    => 205,
                'nama_customer'         => 'SMK Nusantara PPU',
                'npsn'                  => '70037340',
                'nama_kepala_sekolah'   => 'NURAENI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Lombok Gunung Bandang Rt. 002',
                'no_wa_kepala_sekolah'  => '081385948119',
            ],
            [
                'id'                    => 72,
                'nama_customer'         => 'SMK PARTI LOA KULU',
                'npsn'                  => '30405765',
                'nama_kepala_sekolah'   => 'NGESTI PRESVIANTI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. R. ISMANUN',
                'no_wa_kepala_sekolah'  => '082121063398',
            ],
            [
                'id'                    => 73,
                'nama_customer'         => 'SMK PERSADA BHAKTI BALIKPAPAN',
                'npsn'                  => '69960805',
                'nama_kepala_sekolah'   => 'NINDYA USWATUN KHAZANAH',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. PRONA II GG.5 RT 24 NO. 99',
                'no_wa_kepala_sekolah'  => '081234207640',
            ],
            [
                'id'                    => 74,
                'nama_customer'         => 'SMK PESISIR SAMBOJA',
                'npsn'                  => '30405783',
                'nama_kepala_sekolah'   => 'PAKHRUDDIN',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. RAYA BALIKPAPAN-HANDIL II',
                'no_wa_kepala_sekolah'  => '082353098842',
            ],
            [
                'id'                    => 75,
                'nama_customer'         => 'SMK PRASETYA BUDI LUHUR MUARA JAWA',
                'npsn'                  => '30405304',
                'nama_kepala_sekolah'   => 'Fathur Rahman, SHI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. JEND. AHMAD YANI',
                'no_wa_kepala_sekolah'  => '081347970222',
            ],
            [
                'id'                    => 76,
                'nama_customer'         => 'SMK PURWAJAYA LOA JANAN',
                'npsn'                  => '30405788',
                'nama_kepala_sekolah'   => 'Puji Astuti',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. PEMBANGUNAN',
                'no_wa_kepala_sekolah'  => '082137614220',
            ],
            [
                'id'                    => 77,
                'nama_customer'         => 'SMK SINAR PANCASILA',
                'npsn'                  => '30407679',
                'nama_kepala_sekolah'   => 'Yudi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. TELAGA SARI GN.PASIR',
                'no_wa_kepala_sekolah'  => '081347019427',
            ],
            [
                'id'                    => 78,
                'nama_customer'         => 'SMK SWASTA CAHAYA MULIA',
                'npsn'                  => '60726654',
                'nama_kepala_sekolah'   => 'Demos Impo',
                'nip_kepala_sekolah'    => '198408302011011013',
                'alamat'                => 'KAMPUNG RUKUN DAMAI',
                'no_wa_kepala_sekolah'  => '082353948857',
            ],
            [
                'id'                    => 79,
                'nama_customer'         => 'SMK SWASTA PELITA MAHAKAM',
                'npsn'                  => '30409888',
                'nama_kepala_sekolah'   => 'Christanto',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'KAMP. DATAH BILANG ULU',
                'no_wa_kepala_sekolah'  => '085250270883',
            ],
            [
                'id'                    => 80,
                'nama_customer'         => 'SMK SYARIF HIDAYATULLAH MUARA BADAK',
                'npsn'                  => '30407809',
                'nama_kepala_sekolah'   => 'Muhammad Syarif Hidayatullah',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MUARA BADAK-SAMARINDA KM.1 RT 32',
                'no_wa_kepala_sekolah'  => '085343868605',
            ],
            [
                'id'                    => 81,
                'nama_customer'         => 'SMK TUNAS ETAM TENGGARONG SEBERANG',
                'npsn'                  => '30405293',
                'nama_kepala_sekolah'   => 'Sri Wartiningsih',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Baru PT.Kitadin L3 Blok. C Desa Bangunrejo Tenggarong Seberang',
                'no_wa_kepala_sekolah'  => '081350897080',
            ],
            [
                'id'                    => 82,
                'nama_customer'         => 'SMK UTAMA AL-JABAL NUR SAMBOJA',
                'npsn'                  => '30405787',
                'nama_kepala_sekolah'   => 'Agus',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. PELAJAR',
                'no_wa_kepala_sekolah'  => '085752024959',
            ],
            [
                'id'                    => 83,
                'nama_customer'         => 'SMK YP 17 TENGGARONG SEBERANG',
                'npsn'                  => '30405296',
                'nama_kepala_sekolah'   => 'Hadi Irpan',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MANUNGGAL JAYA KM. 17',
                'no_wa_kepala_sekolah'  => '081347707286',
            ],
            [
                'id'                    => 84,
                'nama_customer'         => 'SMK YPK TENGGARONG',
                'npsn'                  => '30400213',
                'nama_kepala_sekolah'   => 'Yonathan Palinggi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MAWAR I NO. 11',
                'no_wa_kepala_sekolah'  => '0811554141',
            ],
            [
                'id'                    => 85,
                'nama_customer'         => 'SMK YPM DIPONEGORO TENGGARONG SEBERANG',
                'npsn'                  => '69764524',
                'nama_kepala_sekolah'   => 'Bahrul Ulum S.pd',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. FLAMBOYAN L.II/D',
                'no_wa_kepala_sekolah'  => '082133335797',
            ],
            [
                'id'                    => 86,
                'nama_customer'         => 'SMK-SPP Negeri Samarinda',
                'npsn'                  => '30407652',
                'nama_kepala_sekolah'   => 'Yeni Ronalisa Saselah',
                'nip_kepala_sekolah'    => '198104292010012013',
                'alamat'                => 'Jl. Thoyib Hadiwijaya',
                'no_wa_kepala_sekolah'  => '085250871185',
            ],
            [
                'id'                    => 87,
                'nama_customer'         => 'SMKN 1 BALIKPAPAN',
                'npsn'                  => '30401516',
                'nama_kepala_sekolah'   => 'Suparman',
                'nip_kepala_sekolah'    => '196812312000061002',
                'alamat'                => 'MARSMA R ISWAHYUDI',
                'no_wa_kepala_sekolah'  => '085332702868',
            ],
            [
                'id'                    => 88,
                'nama_customer'         => 'SMKN 1 BENGALON',
                'npsn'                  => '30404601',
                'nama_kepala_sekolah'   => 'A. ASRIANI',
                'nip_kepala_sekolah'    => '198110112005022003',
                'alamat'                => 'JL. SULAWESI',
                'no_wa_kepala_sekolah'  => '085252390787',
            ],
            [
                'id'                    => 89,
                'nama_customer'         => 'SMKN 1 BERAU',
                'npsn'                  => '30400380',
                'nama_kepala_sekolah'   => 'Akbarunsyah',
                'nip_kepala_sekolah'    => '196811021998021003',
                'alamat'                => 'Pemuda No. 669 Tanjung Redeb',
                'no_wa_kepala_sekolah'  => '08121444268',
            ],
            [
                'id'                    => 90,
                'nama_customer'         => 'SMKN 1 BONGAN',
                'npsn'                  => '30409920',
                'nama_kepala_sekolah'   => 'Zulfaidhah',
                'nip_kepala_sekolah'    => '197302102000122003',
                'alamat'                => 'JL. POROS PETUNG P4HDR RT OO1',
                'no_wa_kepala_sekolah'  => '082251989663',
            ],
            [
                'id'                    => 91,
                'nama_customer'         => 'SMKN 1 BONTANG',
                'npsn'                  => '30401782',
                'nama_kepala_sekolah'   => 'Muhammad Sultan',
                'nip_kepala_sekolah'    => '197306162008011014',
                'alamat'                => 'JL.CIPTOMANGUNKUSUMO NO.2 (EX.PUPUK RAYA)',
                'no_wa_kepala_sekolah'  => '081347071619',
            ],
            [
                'id'                    => 92,
                'nama_customer'         => 'SMKN 1 KALIORANG',
                'npsn'                  => '30407725',
                'nama_kepala_sekolah'   => 'Andi Hasniah Tenri Ola',
                'nip_kepala_sekolah'    => '197904252010012009',
                'alamat'                => 'JL ERY SUPARJAN',
                'no_wa_kepala_sekolah'  => '082190295817',
            ],
            [
                'id'                    => 93,
                'nama_customer'         => 'SMKN 1 KARANGAN',
                'npsn'                  => '30405621',
                'nama_kepala_sekolah'   => 'Ibus I',
                'nip_kepala_sekolah'    => '197806162008011021',
                'alamat'                => 'Jl. Ki Hajar Dewantara Km. 4',
                'no_wa_kepala_sekolah'  => '085250994556',
            ],
            [
                'id'                    => 94,
                'nama_customer'         => 'SMKN 1 KONGBENG',
                'npsn'                  => '30407761',
                'nama_kepala_sekolah'   => 'Bambang Setiono',
                'nip_kepala_sekolah'    => '198403202010011023',
                'alamat'                => 'JL. Hamengkubuwono',
                'no_wa_kepala_sekolah'  => '082353936330',
            ],
            [
                'id'                    => 95,
                'nama_customer'         => 'SMKN 1 LINGGANG BIGUNG',
                'npsn'                  => '69728712',
                'nama_kepala_sekolah'   => 'Luspia Simarmata',
                'nip_kepala_sekolah'    => '197009132003122006',
                'alamat'                => 'LINGGANG BIGUNG',
                'no_wa_kepala_sekolah'  => '085250651621',
            ],
            [
                'id'                    => 96,
                'nama_customer'         => 'SMKN 1 MOOK MANAAR BULATN',
                'npsn'                  => '69786415',
                'nama_kepala_sekolah'   => 'Hasri Hidayawati',
                'nip_kepala_sekolah'    => '197711032011012003',
                'alamat'                => 'Jl. Gerigit RT. I',
                'no_wa_kepala_sekolah'  => '082256963711',
            ],
            [
                'id'                    => 97,
                'nama_customer'         => 'SMKN 1 MUARA BENGKAL',
                'npsn'                  => '69762782',
                'nama_kepala_sekolah'   => 'Aditya Pratama Putra',
                'nip_kepala_sekolah'    => '198811142011011002',
                'alamat'                => 'JL. ABD HAIB NO. 09 Rt.08',
                'no_wa_kepala_sekolah'  => '082151708573',
            ],
            [
                'id'                    => 98,
                'nama_customer'         => 'SMKN 1 MUARA WAHAU',
                'npsn'                  => '30405817',
                'nama_kepala_sekolah'   => 'Avendi Perangin Angin',
                'nip_kepala_sekolah'    => '198511172011011008',
                'alamat'                => 'JL. POROS MUARA WAHAU SANGGATA',
                'no_wa_kepala_sekolah'  => '082273369455',
            ],
            [
                'id'                    => 99,
                'nama_customer'         => 'SMKN 1 PENAJAM PASER UTARA',
                'npsn'                  => '30402082',
                'nama_kepala_sekolah'   => 'Abdul Hamid',
                'nip_kepala_sekolah'    => '197904242003121006',
                'alamat'                => 'JL. NEGARA KM. 43',
                'no_wa_kepala_sekolah'  => '08128975101',
            ],
            [
                'id'                    => 100,
                'nama_customer'         => 'SMKN 1 SANGATTA UTARA',
                'npsn'                  => '30404530',
                'nama_kepala_sekolah'   => 'Abu Bakar',
                'nip_kepala_sekolah'    => '197910282007011015',
                'alamat'                => 'JL MAJAY',
                'no_wa_kepala_sekolah'  => '085350169797',
            ],
            [
                'id'                    => 101,
                'nama_customer'         => 'SMKN 1 SANGKULIRANG',
                'npsn'                  => '69762783',
                'nama_kepala_sekolah'   => 'Panji Ongko Pramono',
                'nip_kepala_sekolah'    => '198704052011011005',
                'alamat'                => 'JL MULAWARMAN BUAL BUAL',
                'no_wa_kepala_sekolah'  => '085393304356',
            ],
            [
                'id'                    => 102,
                'nama_customer'         => 'SMKN 1 SENDAWAR',
                'npsn'                  => '30402391',
                'nama_kepala_sekolah'   => 'Awang Lukmanul Hakim',
                'nip_kepala_sekolah'    => '197104162005021001',
                'alamat'                => 'LALANG BESAR',
                'no_wa_kepala_sekolah'  => '081346220132',
            ],
            [
                'id'                    => 103,
                'nama_customer'         => 'SMKN 1 TANAH GROGOT',
                'npsn'                  => '30400114',
                'nama_kepala_sekolah'   => 'Kaspul Anwar',
                'nip_kepala_sekolah'    => '197004151993031010',
                'alamat'                => 'JL. KI HAJAR DEWANTORO N0. 9',
                'no_wa_kepala_sekolah'  => '082350065690',
            ],
            [
                'id'                    => 104,
                'nama_customer'         => 'SMKN 1 TELEN',
                'npsn'                  => '30405624',
                'nama_kepala_sekolah'   => 'Eko Hadi Purwanto',
                'nip_kepala_sekolah'    => '198401142011011001',
                'alamat'                => 'JL POROS MUARA MANTUN',
                'no_wa_kepala_sekolah'  => '081215138666',
            ],
            [
                'id'                    => 105,
                'nama_customer'         => 'SMKN 1 TERING',
                'npsn'                  => '69728713',
                'nama_kepala_sekolah'   => 'Martha Yeni Triwahyuni',
                'nip_kepala_sekolah'    => '198406082010012025',
                'alamat'                => 'Jln. Poros Kubar Mahulu',
                'no_wa_kepala_sekolah'  => '081254998717',
            ],
            [
                'id'                    => 106,
                'nama_customer'         => 'SMKN 2 BALIKPAPAN',
                'npsn'                  => '30401520',
                'nama_kepala_sekolah'   => 'Mujadi',
                'nip_kepala_sekolah'    => '196706271991031010',
                'alamat'                => 'JL. SOEKARNO-HATTA GN SAMARINDA III',
                'no_wa_kepala_sekolah'  => '08125313546',
            ],
            [
                'id'                    => 107,
                'nama_customer'         => 'SMKN 2 BENGALON',
                'npsn'                  => '30405620',
                'nama_kepala_sekolah'   => 'Patminingsih',
                'nip_kepala_sekolah'    => '198501272010012032',
                'alamat'                => 'POROS SANGATTA MA WAHAU KM 106',
                'no_wa_kepala_sekolah'  => '085250034350',
            ],
            [
                'id'                    => 108,
                'nama_customer'         => 'SMKN 2 BERAU',
                'npsn'                  => '30404245',
                'nama_kepala_sekolah'   => 'Sutini, S.SI, M.P',
                'nip_kepala_sekolah'    => '197607142006042012',
                'alamat'                => 'Jalan Kedaung',
                'no_wa_kepala_sekolah'  => '081336064087',
            ],
            [
                'id'                    => 109,
                'nama_customer'         => 'SMKN 2 BONTANG',
                'npsn'                  => '30404375',
                'nama_kepala_sekolah'   => 'Nurwahidah',
                'nip_kepala_sekolah'    => '197112122006042022',
                'alamat'                => 'JL. CUMI-CUMI NO. 1',
                'no_wa_kepala_sekolah'  => '082154848600',
            ],
            [
                'id'                    => 110,
                'nama_customer'         => 'SMKN 2 PENAJAM PASER UTARA',
                'npsn'                  => '30402083',
                'nama_kepala_sekolah'   => 'Asfianty Abbas Hasan Yunus',
                'nip_kepala_sekolah'    => '197108152006042029',
                'alamat'                => 'JL. PROVINSI KM.8',
                'no_wa_kepala_sekolah'  => '081351674871',
            ],
            [
                'id'                    => 111,
                'nama_customer'         => 'SMKN 2 SANGATTA UTARA',
                'npsn'                  => '69859725',
                'nama_kepala_sekolah'   => 'Mustari',
                'nip_kepala_sekolah'    => '197701152011011005',
                'alamat'                => 'Jl. Padat Karya',
                'no_wa_kepala_sekolah'  => '082151189131',
            ],
            [
                'id'                    => 112,
                'nama_customer'         => 'SMKN 2 SENDAWAR',
                'npsn'                  => '30400556',
                'nama_kepala_sekolah'   => 'Jusran Attan',
                'nip_kepala_sekolah'    => '197107132008011012',
                'alamat'                => 'Jl. Pendidikan RT. XIV Kelurahan Simpang Raya',
                'no_wa_kepala_sekolah'  => '085346868705',
            ],
            [
                'id'                    => 113,
                'nama_customer'         => 'SMKN 2 TANAH GROGOT',
                'npsn'                  => '30400117',
                'nama_kepala_sekolah'   => 'Tanirah Rekuning Diwati',
                'nip_kepala_sekolah'    => '196401101990031011',
                'alamat'                => 'JLN. SANGKURIMAN PO BOX 13',
                'no_wa_kepala_sekolah'  => '08125330983',
            ],
            [
                'id'                    => 114,
                'nama_customer'         => 'SMKN 3 BALIKPAPAN',
                'npsn'                  => '30401519',
                'nama_kepala_sekolah'   => 'H. Sukarni Chandra, S.PD',
                'nip_kepala_sekolah'    => '197312232000121003',
                'alamat'                => 'JL. BELIBIS RSS DAMAI III',
                'no_wa_kepala_sekolah'  => '081645458388',
            ],
            [
                'id'                    => 115,
                'nama_customer'         => 'SMKN 3 BERAU',
                'npsn'                  => '30404356',
                'nama_kepala_sekolah'   => 'Anisa',
                'nip_kepala_sekolah'    => '198501192008032002',
                'alamat'                => 'RAYA TANJUNG BATU',
                'no_wa_kepala_sekolah'  => '08125481386',
            ],
            [
                'id'                    => 116,
                'nama_customer'         => 'SMKN 3 BONTANG',
                'npsn'                  => '30405619',
                'nama_kepala_sekolah'   => 'Arif Munawar',
                'nip_kepala_sekolah'    => '197904112009031002',
                'alamat'                => 'JL. PALEMBANG',
                'no_wa_kepala_sekolah'  => '081250603288',
            ],
            [
                'id'                    => 204,
                'nama_customer'         => 'SMKN 3 SEBULU',
                'npsn'                  => '70054130',
                'nama_kepala_sekolah'   => 'Ali Rohman',
                'nip_kepala_sekolah'    => '197208232008011007',
                'alamat'                => 'Jl. Rapak Pisay RT 01 Desa Selerong',
                'no_wa_kepala_sekolah'  => '081347054056',
            ],
            [
                'id'                    => 117,
                'nama_customer'         => 'SMKN 3 SENDAWAR',
                'npsn'                  => '30406232',
                'nama_kepala_sekolah'   => 'Hayani',
                'nip_kepala_sekolah'    => '196802261994032010',
                'alamat'                => 'Jl. Pelajar, RT 9, Ngenyan Asa, Kec. Barong Tongkok, Kab. Kutai Barat',
                'no_wa_kepala_sekolah'  => '085246382773',
            ],
            [
                'id'                    => 118,
                'nama_customer'         => 'SMKN 3 TANAH GROGOT',
                'npsn'                  => '30405828',
                'nama_kepala_sekolah'   => 'Hendra Hasim',
                'nip_kepala_sekolah'    => '198105222009031001',
                'alamat'                => 'JL. PELOPOR',
                'no_wa_kepala_sekolah'  => '08117227573',
            ],
            [
                'id'                    => 119,
                'nama_customer'         => 'SMKN 4 BALIKPAPAN',
                'npsn'                  => '30401508',
                'nama_kepala_sekolah'   => 'Emilia Monalita',
                'nip_kepala_sekolah'    => '197205221998022001',
                'alamat'                => 'JL. BELIBIS 3 NO. 01',
                'no_wa_kepala_sekolah'  => '087843131049',
            ],
            [
                'id'                    => 120,
                'nama_customer'         => 'SMKN 4 BERAU',
                'npsn'                  => '30409875',
                'nama_kepala_sekolah'   => 'Samsiadi',
                'nip_kepala_sekolah'    => '197709122009042003',
                'alamat'                => 'SURYANATA NO 1 KELAY',
                'no_wa_kepala_sekolah'  => '081347817023',
            ],
            [
                'id'                    => 121,
                'nama_customer'         => 'SMKN 4 PENAJAM PASER UTARA',
                'npsn'                  => '30407270',
                'nama_kepala_sekolah'   => 'Esti Dwi Lestari',
                'nip_kepala_sekolah'    => '197711282009042001',
                'alamat'                => 'JL. PROPINSI KM.27',
                'no_wa_kepala_sekolah'  => '081346257247',
            ],
            [
                'id'                    => 122,
                'nama_customer'         => 'SMKN 4 TANAH GROGOT',
                'npsn'                  => '30406131',
                'nama_kepala_sekolah'   => 'Eny Setyowati',
                'nip_kepala_sekolah'    => '197001121997032006',
                'alamat'                => 'KUSUMA BANGSA KM. 4',
                'no_wa_kepala_sekolah'  => '08125592204',
            ],
            [
                'id'                    => 123,
                'nama_customer'         => 'SMKN 5 BALIKPAPAN',
                'npsn'                  => '30404599',
                'nama_kepala_sekolah'   => 'Muhlis',
                'nip_kepala_sekolah'    => '197505172006041018',
                'alamat'                => 'JL. MULAWARMAN NO. 65',
                'no_wa_kepala_sekolah'  => '085247612626',
            ],
            [
                'id'                    => 124,
                'nama_customer'         => 'SMKN 5 PENAJAM PASER UTARA',
                'npsn'                  => '30407277',
                'nama_kepala_sekolah'   => 'Aris Ringgi Allo',
                'nip_kepala_sekolah'    => '198602142011011003',
                'alamat'                => 'JL. ITCI KM 7 DESA BINUANG KEC. SEPAKU',
                'no_wa_kepala_sekolah'  => '081242233532',
            ],
            [
                'id'                    => 125,
                'nama_customer'         => 'SMKN 6 Balikpapan',
                'npsn'                  => '30409918',
                'nama_kepala_sekolah'   => 'Agus Prihanto',
                'nip_kepala_sekolah'    => '198008192006041006',  // sengaja sama: kepala sekolah yang sama merangkap di dua sekolah
                'alamat'                => 'JL. SOEKARNO HATTA KM.7 RT 61 Graha Indah',
                'no_wa_kepala_sekolah'  => '081649149869',
            ],
            [
                'id'                    => 126,
                'nama_customer'         => 'SMKN 6 BERAU',
                'npsn'                  => '69728696',
                'nama_kepala_sekolah'   => 'Rinto Rahaf',
                'nip_kepala_sekolah'    => '198205062008031001',
                'alamat'                => 'Jl. Pendidikan RT. II',
                'no_wa_kepala_sekolah'  => '081221446880',
            ],
            [
                'id'                    => 206,
                'nama_customer'         => 'SMKN 7 Balikpapan',
                'npsn'                  => '70042039',
                'nama_kepala_sekolah'   => 'ARIES SUTRIYANTO',
                'nip_kepala_sekolah'    => '198404102012121001',
                'alamat'                => 'Jl. Baru Somber No.1 RT 45 Kel.Baru Tengah Balikpapan Barat',
                'no_wa_kepala_sekolah'  => '081347342074',
            ],
            [
                'id'                    => 207,
                'nama_customer'         => 'SMKN 8 Balikpapan',
                'npsn'                  => '70062740',
                'nama_kepala_sekolah'   => 'Agus Prihanto, S.Pd.,M.Pd',  // data lama dipakai (baris ini kosong di excel terbaru)
                'nip_kepala_sekolah'    => '198008192006041006',  // sengaja sama: kepala sekolah yang sama merangkap di dua sekolah
                'alamat'                => 'Jl. Taman Sari Bukit Mutiara Perumahan Wika, Kel Gunung Samarinda',
                'no_wa_kepala_sekolah'  => '081357534291',  // data lama dipakai (baris ini kosong di excel terbaru)
            ],
            [
                'id'                    => 127,
                'nama_customer'         => 'SMKS ADZKIYA',
                'npsn'                  => '30407677',
                'nama_kepala_sekolah'   => 'Aprilya Ristya Haryanti',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MULAWARMAN KOMPLEK PERUMAHAN RAWA MANGUN INDAH',
                'no_wa_kepala_sekolah'  => '082157344494',
            ],
            [
                'id'                    => 128,
                'nama_customer'         => 'SMKS AIRLANGGA BALIKPAPAN',
                'npsn'                  => '30401517',
                'nama_kepala_sekolah'   => 'Saeful',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. S. PARMAN (GN. GUNTUR) NO. 14',
                'no_wa_kepala_sekolah'  => '081210544984',
            ],
            [
                'id'                    => 129,
                'nama_customer'         => 'SMKS Al Azhar Samarinda',
                'npsn'                  => '30406107',
                'nama_kepala_sekolah'   => 'Haslinda Yulia',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Muh.Said RT 12',
                'no_wa_kepala_sekolah'  => '082255104545',
            ],
            [
                'id'                    => 130,
                'nama_customer'         => 'SMKS AL FALAH QUEEN',
                'npsn'                  => '69775247',
                'nama_kepala_sekolah'   => 'Nasyruddin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. H. Isa II Gg Wira RT. 07',
                'no_wa_kepala_sekolah'  => '085349110124',
            ],
            [
                'id'                    => 131,
                'nama_customer'         => 'SMKS AL IKHLAS LONG KALI',
                'npsn'                  => '69759028',
                'nama_kepala_sekolah'   => 'Abd. Rahman',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL MESJID NURUL IJTIHAD KM 65',
                'no_wa_kepala_sekolah'  => '085398232454',
            ],
            [
                'id'                    => 132,
                'nama_customer'         => 'SMKS AL KAUTSAR BENGALON',
                'npsn'                  => '30404455',
                'nama_kepala_sekolah'   => 'Mariatun',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. HAUR KUNING SUMBER MAKMUR',
                'no_wa_kepala_sekolah'  => '085250737584',
            ],
            [
                'id'                    => 133,
                'nama_customer'         => 'SMKS Al Khairiyah Samarinda',
                'npsn'                  => '30401056',
                'nama_kepala_sekolah'   => 'Ngatiran',
                'nip_kepala_sekolah'    => '196701012007011064',
                'alamat'                => 'Jl. KH. Abul Hasan No.77',
                'no_wa_kepala_sekolah'  => '082155205920',
            ],
            [
                'id'                    => 134,
                'nama_customer'         => 'SMKS AVE BUNGEN TANA',
                'npsn'                  => '30400571',
                'nama_kepala_sekolah'   => 'Robertus Rindarwoko Wahyu Santoso',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. KAMPUNG BIGUNG BARU',
                'no_wa_kepala_sekolah'  => '08115824609',
            ],
            [
                'id'                    => 135,
                'nama_customer'         => 'SMKS Cendana DDI Samarinda',
                'npsn'                  => '30403014',
                'nama_kepala_sekolah'   => 'Bendi Suryadi',
                'nip_kepala_sekolah'    => '198312102011011003',
                'alamat'                => 'Jl. Banggeris',
                'no_wa_kepala_sekolah'  => '081253113896',
            ],
            [
                'id'                    => 136,
                'nama_customer'         => 'SMKS CENDIKIA',
                'npsn'                  => '30407788',
                'nama_kepala_sekolah'   => 'Rustan Tobba',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Piere Tendean Rt 18 No. 45',
                'no_wa_kepala_sekolah'  => '085347224495',
            ],
            [
                'id'                    => 137,
                'nama_customer'         => 'SMKS Darussalam Samarinda',
                'npsn'                  => '30404604',
                'nama_kepala_sekolah'   => 'Nurhadi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. KH. Wahid Hasyim',
                'no_wa_kepala_sekolah'  => '081346213000',
            ],
            [
                'id'                    => 138,
                'nama_customer'         => 'SMKS DUTA BANGSA BALIKPAPAN',
                'npsn'                  => '30401515',
                'nama_kepala_sekolah'   => 'Dyah Retno Wulandari',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'MULAWARMAN',
                'no_wa_kepala_sekolah'  => '085393565588',
            ],
            [
                'id'                    => 139,
                'nama_customer'         => 'SMKS Farmasi Samarinda',
                'npsn'                  => '30404359',
                'nama_kepala_sekolah'   => 'Syahrudin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. P. Hidayatullah Gg. Bhakti No.16',
                'no_wa_kepala_sekolah'  => '085247476223',
            ],
            [
                'id'                    => 140,
                'nama_customer'         => 'SMKS GALILEA',
                'npsn'                  => '30409872',
                'nama_kepala_sekolah'   => 'Christina Lullung',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. TARAKAN',
                'no_wa_kepala_sekolah'  => '081254574620',
            ],
            [
                'id'                    => 141,
                'nama_customer'         => 'SMKS HASANUDDIN SANGATTA SELATAN',
                'npsn'                  => '30400778',
                'nama_kepala_sekolah'   => 'M. Yamin Dg. Materu',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Loa Mali No.40 RT.02 Sangatta Selatan',
                'no_wa_kepala_sekolah'  => '0811587752',
            ],
            [
                'id'                    => 142,
                'nama_customer'         => 'SMKS HIDAYATUL MUBTADIIN KONGBENG',
                'npsn'                  => '30400776',
                'nama_kepala_sekolah'   => 'SANDOSI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. Mulawarman SP 4 Desa Marga Mulia',
                'no_wa_kepala_sekolah'  => '081335654445',
            ],
            [
                'id'                    => 143,
                'nama_customer'         => 'SMKS IBNU KHALDUN BALIKPAPAN',
                'npsn'                  => '30401513',
                'nama_kepala_sekolah'   => 'TJETJEP EFFENDI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JLN. SEMOI NO.23',
                'no_wa_kepala_sekolah'  => '081347999449',
            ],
            [
                'id'                    => 144,
                'nama_customer'         => 'SMKS INSAN CEMERLANG',
                'npsn'                  => '69786401',
                'nama_kepala_sekolah'   => 'Abdu Rahim',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Raja Alam I, Kilo 5 (Kampus STIPER)',
                'no_wa_kepala_sekolah'  => '081354467061',
            ],
            [
                'id'                    => 145,
                'nama_customer'         => 'SMKS INTEGRAL HIDAYATULLAH BERAU',
                'npsn'                  => '30404243',
                'nama_kepala_sekolah'   => 'Bahri',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL PANGERAN HIDAYATULLAH TANJUNG REDEB BERAU',
                'no_wa_kepala_sekolah'  => '081250174476',
            ],
            [
                'id'                    => 146,
                'nama_customer'         => 'SMKS ISLAM NURUL HIKMAH',
                'npsn'                  => '30404577',
                'nama_kepala_sekolah'   => 'Akhmad Yamsi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. YOS SUDARSO III NO. 34',
                'no_wa_kepala_sekolah'  => '085246992303',
            ],
            [
                'id'                    => 147,
                'nama_customer'         => 'SMKS Istiqomah Muhammadiyah 4 Samarinda',
                'npsn'                  => '30401070',
                'nama_kepala_sekolah'   => 'Jujuk Purnawan',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. A.W. Syahranie RT. 25',
                'no_wa_kepala_sekolah'  => '081347710238',
            ],
            [
                'id'                    => 148,
                'nama_customer'         => 'SMKS IT AL AQSHA BALIKPAPAN',
                'npsn'                  => '30402921',
                'nama_kepala_sekolah'   => 'Nurul Huda',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MARSMA R. ISWAHYUDI NO. 10 A',
                'no_wa_kepala_sekolah'  => '081520395582',
            ],
            [
                'id'                    => 149,
                'nama_customer'         => 'SMKS IT BANI ABDURRAHMAN',
                'npsn'                  => '69755557',
                'nama_kepala_sekolah'   => 'Irsyad',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. ARIF RAHMAN HAKIM KM.03 RT.51',
                'no_wa_kepala_sekolah'  => '081347755508',
            ],
            [
                'id'                    => 150,
                'nama_customer'         => 'SMKS IT Subulussalam',
                'npsn'                  => '30405842',
                'nama_kepala_sekolah'   => 'Sukir',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Subulussalam RT.37',
                'no_wa_kepala_sekolah'  => '081247308152',
            ],
            [
                'id'                    => 151,
                'nama_customer'         => 'SMKS Jamiatul Muttaqin',
                'npsn'                  => '30407724',
                'nama_kepala_sekolah'   => 'Masum',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'BOJONEGORO',
                'no_wa_kepala_sekolah'  => '083140432946',
            ],
            [
                'id'                    => 152,
                'nama_customer'         => 'SMKS KARTIKA V 1 BALIKPAPAN',
                'npsn'                  => '30401512',
                'nama_kepala_sekolah'   => 'Harsono',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. TANJUNG PURA III',
                'no_wa_kepala_sekolah'  => '081346511808',
            ],
            [
                'id'                    => 153,
                'nama_customer'         => 'SMKS Katolik 2 WR. Soepratman',
                'npsn'                  => '30404129',
                'nama_kepala_sekolah'   => 'Patrisia Retty',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. WR. Soepratman No.3 RT.07',
                'no_wa_kepala_sekolah'  => '085250547474',
            ],
            [
                'id'                    => 154,
                'nama_customer'         => 'SMKS KERTANEGARA KUARO',
                'npsn'                  => '30407736',
                'nama_kepala_sekolah'   => 'Rahmi Namirotulmina',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JLN. RAYA. KM 113',
                'no_wa_kepala_sekolah'  => '08121589849',
            ],
            [
                'id'                    => 155,
                'nama_customer'         => 'SMKS KESEHATAN AIRLANGGA',
                'npsn'                  => '69786293',
                'nama_kepala_sekolah'   => 'Firmansyah',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. S Parman No. 14 Gunung Guntur',
                'no_wa_kepala_sekolah'  => '082158754823',
            ],
            [
                'id'                    => 156,
                'nama_customer'         => 'SMKS Kesehatan Samarinda',
                'npsn'                  => '30405836',
                'nama_kepala_sekolah'   => 'ANDI SYAKIR',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Perjuangan No. 2',
                'no_wa_kepala_sekolah'  => '081350040746',
            ],
            [
                'id'                    => 157,
                'nama_customer'         => 'SMKS KUTIM CEMERLANG',
                'npsn'                  => '30405683',
                'nama_kepala_sekolah'   => 'Rasidi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Poros Simpang 3 Bontang Sangatta',
                'no_wa_kepala_sekolah'  => '085229821243',
            ],
            [
                'id'                    => 158,
                'nama_customer'         => 'SMKS MAARIF NU 01 BERAU',
                'npsn'                  => '30404525',
                'nama_kepala_sekolah'   => 'Suardi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MAARIF',
                'no_wa_kepala_sekolah'  => '082293347373',
            ],
            [
                'id'                    => 159,
                'nama_customer'         => 'SMKS MARITIM INDONESIA',
                'npsn'                  => '30401784',
                'nama_kepala_sekolah'   => 'Ridwan',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. LUMBA-LUMBA',
                'no_wa_kepala_sekolah'  => '08125323241',
            ],
            [
                'id'                    => 160,
                'nama_customer'         => 'SMKS Medika Samarinda',
                'npsn'                  => '30407767',
                'nama_kepala_sekolah'   => 'Musmulyadi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Padat Karya 46C Bengkuring Luar',
                'no_wa_kepala_sekolah'  => '085281755549',
            ],
            [
                'id'                    => 161,
                'nama_customer'         => 'SMKS Miftahul Ulum Samarinda',
                'npsn'                  => '30401085',
                'nama_kepala_sekolah'   => 'Nurliana, Se',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Penangkaran Buaya RT. 24 Makroman SMD',
                'no_wa_kepala_sekolah'  => '082255524058',
            ],
            [
                'id'                    => 162,
                'nama_customer'         => 'SMKS MUHAMADDIAH',
                'npsn'                  => '30407288',
                'nama_kepala_sekolah'   => 'Ahan A',
                'nip_kepala_sekolah'    => '196806162006041011',
                'alamat'                => 'JLN.PROVINSI KM.48 KEC. BABULU KAB. PENAJAM PASER UTARA',
                'no_wa_kepala_sekolah'  => '081346284470',
            ],
            [
                'id'                    => 163,
                'nama_customer'         => 'SMKS MUHAMMADIYAH',
                'npsn'                  => '30404230',
                'nama_kepala_sekolah'   => 'Darul Ihsan',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. RAJA ALAM KM.5',
                'no_wa_kepala_sekolah'  => '085247275669',
            ],
            [
                'id'                    => 164,
                'nama_customer'         => 'SMKS MUHAMMADIYAH 1 BALIKPAPAN',
                'npsn'                  => '30401511',
                'nama_kepala_sekolah'   => 'Sahrul',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. LETJEND S. PARMAN NO. 19 RT. 24',
                'no_wa_kepala_sekolah'  => '0817810801',
            ],
            [
                'id'                    => 165,
                'nama_customer'         => 'SMKS Muhammadiyah 1 Samarinda',
                'npsn'                  => '30401086',
                'nama_kepala_sekolah'   => 'Erniyati',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. KH. Abdul Mutalib No. 8 RT. 10',
                'no_wa_kepala_sekolah'  => '081350579081',
            ],
            [
                'id'                    => 166,
                'nama_customer'         => 'SMKS MUHAMMADIYAH 1 SANGATTA UTARA',
                'npsn'                  => '30404529',
                'nama_kepala_sekolah'   => 'Fristianingsih',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. K. H. AHMAD DAHLAN',
                'no_wa_kepala_sekolah'  => '081231075960',
            ],
            [
                'id'                    => 167,
                'nama_customer'         => 'SMKS Muhammadiyah 2 Samarinda',
                'npsn'                  => '30401087',
                'nama_kepala_sekolah'   => 'La Aida',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Siti aisyah No. 19',
                'no_wa_kepala_sekolah'  => '08125880362',
            ],
            [
                'id'                    => 168,
                'nama_customer'         => 'SMKS Muhammadiyah 3 Samarinda',
                'npsn'                  => '30401088',
                'nama_kepala_sekolah'   => 'Sugeng Riyadi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Delima Dalam RT. 53',
                'no_wa_kepala_sekolah'  => '081347071074',
            ],
            [
                'id'                    => 169,
                'nama_customer'         => 'SMKS MUHAMMADIYAH BONTANG',
                'npsn'                  => '30401783',
                'nama_kepala_sekolah'   => 'Adip Muhlisin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. GAMELAN RT 15 NO. 8',
                'no_wa_kepala_sekolah'  => '081347214368',
            ],
            [
                'id'                    => 170,
                'nama_customer'         => 'SMKS MUHAMMADIYAH LONG IKIS',
                'npsn'                  => '30405265',
                'nama_kepala_sekolah'   => 'Gita Ayu Ridiyanthi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL NEGARA KM 84',
                'no_wa_kepala_sekolah'  => '085252955361',
            ],
            [
                'id'                    => 171,
                'nama_customer'         => 'SMKS MUHAMMADIYAH SANGKULIRANG',
                'npsn'                  => '30404457',
                'nama_kepala_sekolah'   => 'Samsuddin Haddade',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. DMG SETIA NO 06',
                'no_wa_kepala_sekolah'  => '081347569833',
            ],
            [
                'id'                    => 172,
                'nama_customer'         => 'SMKS MULAWARMAN BALIKPAPAN',
                'npsn'                  => '30402922',
                'nama_kepala_sekolah'   => 'Santi Setianing Hutami',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. HENDRIAWAN SIE MARTADINATA',
                'no_wa_kepala_sekolah'  => '08114518071',
            ],
            [
                'id'                    => 173,
                'nama_customer'         => 'SMKS Nabil Husein Samarinda',
                'npsn'                  => '30404274',
                'nama_kepala_sekolah'   => 'Heti Irmayanti',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. RAPAK INDAH NO.1',
                'no_wa_kepala_sekolah'  => '081277789811',
            ],
            [
                'id'                    => 174,
                'nama_customer'         => 'SMKS NAHDLATUL ULAMA BALIKPAPAN',
                'npsn'                  => '30406263',
                'nama_kepala_sekolah'   => 'BADRUS SYAMSI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Letjend S. Parman No. 47 RT. 22',
                'no_wa_kepala_sekolah'  => '085277411111',
            ],
            [
                'id'                    => 175,
                'nama_customer'         => 'SMKS Nuri Samarinda',
                'npsn'                  => '30401073',
                'nama_kepala_sekolah'   => 'Agus Riadi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Ahmad Yani Gg.Masyarakat No.2 (Gedung Eks.Akademi Kebidanan Permata Husada)',
                'no_wa_kepala_sekolah'  => '08125533913',
            ],
            [
                'id'                    => 176,
                'nama_customer'         => 'SMKS NUSANTARA BALIKPAPAN',
                'npsn'                  => '30401505',
                'nama_kepala_sekolah'   => 'DJUMARDIN',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. GURINDA 4 NO. 34',
                'no_wa_kepala_sekolah'  => '08115450666',
            ],
            [
                'id'                    => 177,
                'nama_customer'         => 'SMKS NUSANTARA MANDIRI',
                'npsn'                  => '30405691',
                'nama_kepala_sekolah'   => 'Bahrun Amin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL.Banjarmasin No 29 Rt.21',
                'no_wa_kepala_sekolah'  => '082159592527',
            ],
            [
                'id'                    => 178,
                'nama_customer'         => 'SMKS PANCA DHARMA BALIKPAPAN',
                'npsn'                  => '30401486',
                'nama_kepala_sekolah'   => 'SUSIARTI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. JEND. SUDIRMAN NO. 04',
                'no_wa_kepala_sekolah'  => '08125474566',
            ],
            [
                'id'                    => 179,
                'nama_customer'         => 'SMKS PANGERAN ANTASARI BALIKPAPAN',
                'npsn'                  => '30401485',
                'nama_kepala_sekolah'   => 'Imam Rakhmat',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Mayjend Sutoyo RT. 38 No. 01',
                'no_wa_kepala_sekolah'  => '0811531945',
            ],
            [
                'id'                    => 180,
                'nama_customer'         => 'SMKS PELITA GAMA PENAJAM',
                'npsn'                  => '30402084',
                'nama_kepala_sekolah'   => 'RANDHI',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL.PROPINSI KM. 7 Rt.01',
                'no_wa_kepala_sekolah'  => '081254903687',
            ],
            [
                'id'                    => 181,
                'nama_customer'         => 'SMKS Pemuda Samarinda',
                'npsn'                  => '30401075',
                'nama_kepala_sekolah'   => 'Lilik Mujiati Ningsih',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Gunung Cermai No. 4 RT.40 RW.1 Samarinda',
                'no_wa_kepala_sekolah'  => '081346359857',
            ],
            [
                'id'                    => 182,
                'nama_customer'         => 'SMKS PERAWAT SINGA GEWEH SANGATTA SELATAN',
                'npsn'                  => '30405622',
                'nama_kepala_sekolah'   => 'H.Sutiman R S',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL MULAWARMAN No 64',
                'no_wa_kepala_sekolah'  => '08115864747',
            ],
            [
                'id'                    => 183,
                'nama_customer'         => 'SMKS PERTIWI BALIKPAPAN',
                'npsn'                  => '30401464',
                'nama_kepala_sekolah'   => 'Bambang Sumarwoto',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. JEND. SUDIRMAN RT.35 No.72 Kel.Damai-Balikpapan Kota-Kota Balikpapan-Kaltim',
                'no_wa_kepala_sekolah'  => '081253140453',
            ],
            [
                'id'                    => 184,
                'nama_customer'         => 'SMKS PGRI 2 TANAH GROGOT',
                'npsn'                  => '30405357',
                'nama_kepala_sekolah'   => 'Amir Hamzah',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. RM NOTO SUNARDI',
                'no_wa_kepala_sekolah'  => '082151519539',
            ],
            [
                'id'                    => 185,
                'nama_customer'         => 'SMKS PGRI MUARA KOMAM',
                'npsn'                  => '69786428',
                'nama_kepala_sekolah'   => 'Mochamad Komaruddin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jalan Negara KM 170 Muara Komam',
                'no_wa_kepala_sekolah'  => '082255578458',
            ],
            [
                'id'                    => 186,
                'nama_customer'         => 'SMKS Plus Melati Samarinda',
                'npsn'                  => '30405709',
                'nama_kepala_sekolah'   => 'Muji Hariandi',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. H.A.M. M. Rifaddin',
                'no_wa_kepala_sekolah'  => '085654251110',
            ],
            [
                'id'                    => 187,
                'nama_customer'         => 'SMKS PURNAMA 1 BARONG TONGKOK',
                'npsn'                  => '30400570',
                'nama_kepala_sekolah'   => 'Robert Yunsan',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'PATIMURA BUSUR',
                'no_wa_kepala_sekolah'  => '08115804812',
            ],
            [
                'id'                    => 188,
                'nama_customer'         => 'SMKS PUTRA BANGSA BONTANG',
                'npsn'                  => '30401781',
                'nama_kepala_sekolah'   => 'Muslimin',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. KS. TUBUN NO. 70',
                'no_wa_kepala_sekolah'  => '081347958475',
            ],
            [
                'id'                    => 189,
                'nama_customer'         => 'SMKS SABILAL MUHTADIN BALIKPAPAN',
                'npsn'                  => '30401463',
                'nama_kepala_sekolah'   => 'Madinatul Munawarah,s.pd',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. PANGERAN ANTASARI 51',
                'no_wa_kepala_sekolah'  => '085246518863',
            ],
            [
                'id'                    => 190,
                'nama_customer'         => 'SMKS SEHAT PERSADA',
                'npsn'                  => '30404244',
                'nama_kepala_sekolah'   => 'Lucyana Dewi Safitri',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Gunung Panjang',
                'no_wa_kepala_sekolah'  => '081250282020',
            ],
            [
                'id'                    => 191,
                'nama_customer'         => 'SMKS SETIA BUDI BALIKPAPAN',
                'npsn'                  => '30401462',
                'nama_kepala_sekolah'   => 'Eka Budi Hartono',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. SOEKARNO-HATTA KM 2 NO. 3',
                'no_wa_kepala_sekolah'  => '082134825333',
            ],
            [
                'id'                    => 192,
                'nama_customer'         => 'SMKS SINAR ABADI MELAK',
                'npsn'                  => '30400569',
                'nama_kepala_sekolah'   => 'Awang Ramadhani Saputra',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. PATIMURA',
                'no_wa_kepala_sekolah'  => '082332871945',
            ],
            [
                'id'                    => 193,
                'nama_customer'         => 'SMKS SURYA MANDALA SENDAWAR',
                'npsn'                  => '30402393',
                'nama_kepala_sekolah'   => 'Nuriyati, S. Pd. M. Pd',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. AWANG LONG SENOPATI',
                'no_wa_kepala_sekolah'  => '08121980767',
            ],
            [
                'id'                    => 194,
                'nama_customer'         => 'SMKS SYAICHONA CHOLIL',
                'npsn'                  => '30401460',
                'nama_kepala_sekolah'   => 'Siti Hadijah Achmad',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. MULAWARMAN GG. ARJUNA',
                'no_wa_kepala_sekolah'  => '081253771757',
            ],
            [
                'id'                    => 195,
                'nama_customer'         => 'SMKS Terpadu Madina Samarinda',
                'npsn'                  => '30406110',
                'nama_kepala_sekolah'   => 'Atriyo Perwiratama',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Mugirejo Rt.18 No.37 Lubuk Sawah',
                'no_wa_kepala_sekolah'  => '082257022006',
            ],
            [
                'id'                    => 196,
                'nama_customer'         => 'SMKS TI Airlangga',
                'npsn'                  => '30404271',
                'nama_kepala_sekolah'   => 'Muhammad Yani',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Pahlawan 2A Samarinda',
                'no_wa_kepala_sekolah'  => '085249665521',
            ],
            [
                'id'                    => 197,
                'nama_customer'         => 'SMKS TI Labbaika',
                'npsn'                  => '30405722',
                'nama_kepala_sekolah'   => 'Ahmad Ade Sulaiman',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. KH.Harun Nafsi',
                'no_wa_kepala_sekolah'  => '08125515241',
            ],
            [
                'id'                    => 198,
                'nama_customer'         => 'SMKS TI Pratama PGRI Samarinda',
                'npsn'                  => '30406109',
                'nama_kepala_sekolah'   => 'Syaiful Rachman',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jl. Kemakmuran Komplek Pelita',
                'no_wa_kepala_sekolah'  => '082268884522',
            ],
            [
                'id'                    => 199,
                'nama_customer'         => 'SMKS TRI MITRA TELAGA SARI',
                'npsn'                  => '30402923',
                'nama_kepala_sekolah'   => 'Vera Widya Hasanah',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. TELAGA SARI NO. 01 KOMPLEK PELAJAR GN PASIR',
                'no_wa_kepala_sekolah'  => '085348553600',
            ],
            [
                'id'                    => 200,
                'nama_customer'         => 'SMKS YKPP BONTANG',
                'npsn'                  => '30401779',
                'nama_kepala_sekolah'   => 'Sahrir',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'Jalan Selat Makassar RT. 25 No. 25',
                'no_wa_kepala_sekolah'  => '082158856800',
            ],
            [
                'id'                    => 201,
                'nama_customer'         => 'SMKS YP RIGOMASI BONTANG',
                'npsn'                  => '30401778',
                'nama_kepala_sekolah'   => 'Rifkah Ningtias',
                'nip_kepala_sekolah'    => null,
                'alamat'                => 'JL. AHMAD YANI NO. 1 RT.03 KEL.API-API KEC.BONTANG UTARA KOTA BONTANG',
                'no_wa_kepala_sekolah'  => '082158800754',
            ],
            [
                'id'                    => 202,
                'nama_customer'         => 'SMKS YPS Samarinda',
                'npsn'                  => '30401090',
                'nama_kepala_sekolah'   => 'Sudirman',
                'nip_kepala_sekolah'    => '198211062023211004',
                'alamat'                => 'Jl. Merdeka No.42 RT.95',
                'no_wa_kepala_sekolah'  => '085244227469',
            ],        ];
    }
}