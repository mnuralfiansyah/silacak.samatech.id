<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

// php artisan db:seed --class=PoSekolahSeeder
class PoSekolahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // 1) Satu query untuk semua CO sekaligus (group by customer_order_id + barang_id)
        $rows = DB::table('customer_order_siswa_items AS c')
            ->join('barangs AS b', 'b.id', '=', 'c.barang_id')
            ->groupBy('c.customer_order_id', 'b.id')
            ->selectRaw('c.customer_order_id, b.id AS barang_id, COUNT(*) AS qty')
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $grouped = $rows->groupBy('customer_order_id');
        $coIds   = $grouped->keys()->all();

        DB::beginTransaction();
        try {
            // 2) Hapus dulu data lama utk CO yang sedang diproses (biar re-run = replace, bukan nambah)
            DB::table('customer_order_barangs')
                ->whereIn('customer_order_id', $coIds)
                ->delete();

            // 3) Insert ulang dari hasil hitung terbaru
            $insertData = $rows->map(function ($r) use ($now) {
                return [
                    'customer_order_id' => $r->customer_order_id,
                    'barang_id'          => $r->barang_id,
                    'qty'                => $r->qty,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ];
            })->all();

            foreach (array_chunk($insertData, 1000) as $chunk) {
                DB::table('customer_order_barangs')->insert($chunk);
            }

            // 4) Update jumlah_qty per CO dari data yang sudah dihitung di memori
            $cases = [];
            foreach ($grouped as $customerOrderId => $items) {
                $sum = $items->sum('qty');
                $cases[] = "WHEN {$customerOrderId} THEN {$sum}";
            }

            $idsStr   = implode(',', $coIds);
            $caseStr  = implode(' ', $cases);

            DB::statement("
                UPDATE customer_orders
                SET jumlah_qty = CASE id {$caseStr} END,
                    updated_at = ?
                WHERE id IN ({$idsStr})
            ", [$now]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}