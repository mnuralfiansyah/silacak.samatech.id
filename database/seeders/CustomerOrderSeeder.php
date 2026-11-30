<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderSiswaItem;
use Illuminate\Database\Seeder;


// php artisan db:seed --class=CustomerOrderSeeder
class CustomerOrderSeeder extends Seeder
{
    protected array $itemMapFlag = [
        'is_sabuk'     => 'SABUK SMK',
        'is_jilbab'    => 'JILBAB SMK',
        'is_topi'      => 'TOPI SMK',
        'is_kaos_kaki' => 'KAOS KAKI SMK',
        'is_dasi'      => 'DASI SMK',
        'is_tas'       => 'TAS SEKOLAH',
    ];

    /** Baris yang siap di-bulk insert */
    protected array $rows = [];

    /** Set kombinasi "siswa_id-customer_order_id-barang_id" yang sudah/akan ada */
    protected array $existing = [];

    public function run(): void
    {
        $barangMap = Barang::pluck('id', 'nama_barang');

        // Preload data yang sudah ada -> gantikan query SELECT di firstOrCreate (cuma 1x query)
        CustomerOrderSiswaItem::select('siswa_id', 'customer_order_id', 'barang_id')
            ->get()
            ->each(function ($item) {
                $this->existing[$this->key($item->siswa_id, $item->customer_order_id, $item->barang_id)] = true;
            });

        $cos = CustomerOrder::with('customer_order_siswa')->get();

        foreach ($cos as $co) {
            foreach ($co->customer_order_siswa as $siswa) {

                // 1. BAJU -> ukuran_baju + keterangan_baju (Panjang/Pendek)
                if (!empty($siswa->ukuran_baju) && !empty($siswa->keterangan_baju)) {
                    $this->collectUkuranItem(
                        $barangMap, $siswa, $co, $siswa->ukuran_baju,
                        'BAJU SMK - ' . strtoupper(trim($siswa->keterangan_baju)) . ' - UK. {ukuran}'
                    );
                }

                // 2. CELANA -> hanya varian "Panjang" di master barang
                if (!empty($siswa->ukuran_celana)) {
                    $this->collectUkuranItem(
                        $barangMap, $siswa, $co, $siswa->ukuran_celana,
                        'CELANA SMK - PANJANG - UK. {ukuran}'
                    );
                }

                // 3. ROK -> ukuran_rok + keterangan_rok (Panjang/Pendek)
                if (!empty($siswa->ukuran_rok) && !empty($siswa->keterangan_rok)) {
                    $this->collectUkuranItem(
                        $barangMap, $siswa, $co, $siswa->ukuran_rok,
                        'ROK SMK - ' . strtoupper(trim($siswa->keterangan_rok)) . ' - UK. {ukuran}'
                    );
                }

                // 4. SEPATU
                if (!empty($siswa->ukuran_sepatu)) {
                    $this->collectUkuranItem(
                        $barangMap, $siswa, $co, $siswa->ukuran_sepatu,
                        'SEPATU - UK. {ukuran}'
                    );
                }

                // 5. Item boolean/flag
                foreach ($this->itemMapFlag as $field => $namaBarang) {
                    if ((int) ($siswa->{$field} ?? 0) === 1) {
                        $this->collectItem($barangMap, $siswa, $co, $namaBarang);
                    }
                }
            }
        }

        // CustomerOrderSiswaItem

        // Bulk insert, dipecah per 1000 baris biar aman dari limit packet DB
        foreach (array_chunk($this->rows, 1000) as $chunk) {
            CustomerOrderSiswaItem::insert($chunk);
        }

        $this->command?->info(count($this->rows) . ' baris baru berhasil di-insert.');
    }

    protected function collectUkuranItem($barangMap, $siswa, $co, ?string $ukuran, string $pattern): void
    {
        if (empty($ukuran)) {
            return;
        }

        $namaBarang = str_replace('{ukuran}', $this->normalizeUkuran($ukuran), $pattern);
        $this->collectItem($barangMap, $siswa, $co, $namaBarang);
    }

    /**
     * Cari barang_id, cek duplikat via Set (gantikan firstOrCreate),
     * lalu kumpulkan ke $rows untuk di-bulk insert nanti.
     */
    protected function collectItem($barangMap, $siswa, $co, string $namaBarang): void
    {
        $barangId = $barangMap[$namaBarang] ?? null;

        if (!$barangId) {
            print_r([
                'nama_barang' => $namaBarang,
                'siswa_id' => $siswa->id,
                'customer_order_id' => $co->id,
            ]);
            exit;
        }

        $key = $this->key($siswa->id, $co->id, $barangId);

        if (isset($this->existing[$key])) {
            return; // sudah ada -> sama seperti firstOrCreate, tidak insert lagi
        }
        $this->existing[$key] = true;

        $this->rows[] = [
            'siswa_id' => $siswa->id,
            'customer_order_id' => $co->id,
            'barang_id' => $barangId,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    protected function key($siswaId, $customerOrderId, $barangId): string
    {
        return "{$siswaId}-{$customerOrderId}-{$barangId}";
    }

    protected function normalizeUkuran(string $ukuran): string
    {
        $ukuran = strtoupper(trim($ukuran));

        if (preg_match('/^(X{3,})L$/', $ukuran, $m)) {
            $ukuran = strlen($m[1]) . 'XL';
        }

        return $ukuran;
    }
}