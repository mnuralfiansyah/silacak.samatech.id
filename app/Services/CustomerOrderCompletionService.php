<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Models\PengeluaranBarang;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CustomerOrderCompletionService
{
    public function isFulfilled(CustomerOrder $order): bool
    {
        $required = $this->requiredQuantities($order);

        if ($required->isEmpty()) {
            return false;
        }

        $issued = PengeluaranBarang::query()
            ->join('pengeluarans', 'pengeluarans.id', '=', 'pengeluaran_barangs.pengeluaran_id')
            ->where('pengeluarans.customer_order_id', $order->id)
            ->where('pengeluarans.is_verified', true)
            ->whereNull('pengeluarans.deleted_at')
            ->whereNull('pengeluaran_barangs.deleted_at')
            ->whereIn('pengeluaran_barangs.customer_order_barang_id', $required->keys())
            ->select(
                'pengeluaran_barangs.customer_order_barang_id',
                DB::raw('SUM(pengeluaran_barangs.qty) as issued_qty')
            )
            ->groupBy('pengeluaran_barangs.customer_order_barang_id')
            ->pluck('issued_qty', 'pengeluaran_barangs.customer_order_barang_id');

        return $this->quantitiesFulfill($required, $issued);
    }

    public function requiredQuantities(CustomerOrder $order): Collection
    {
        $roots = $order->barangs()
            ->whereNull('parent_id')
            ->with(['varian:id,parent_id,qty'])
            ->get(['id', 'qty']);

        $required = collect();
        foreach ($roots as $root) {
            if ($root->varian->isNotEmpty()) {
                foreach ($root->varian as $variant) {
                    $required->put((int)$variant->id, (int)$variant->qty);
                }

                continue;
            }

            $required->put((int)$root->id, (int)$root->qty);
        }

        return $required;
    }

    public function quantitiesFulfill(iterable $required, iterable $issued): bool
    {
        $requiredQuantities = $this->integerMap($required);
        $issuedQuantities = $this->integerMap($issued);

        if ($requiredQuantities->isEmpty()) {
            return false;
        }

        return $requiredQuantities->every(
            fn (int $qty, int|string $id) => (int)$issuedQuantities->get((int)$id, 0) >= $qty
        );
    }

    public function quantitiesAreSingleFullIssue(
        iterable $required,
        iterable $requested,
        iterable $previouslyIssued
    ): bool {
        $requiredQuantities = $this->integerMap($required);
        $previouslyIssuedQuantities = $this->integerMap($previouslyIssued);

        if ($requiredQuantities->isEmpty()) {
            return false;
        }

        $wasAlreadyIssued = $requiredQuantities->keys()->contains(
            fn (int $id) => (int)$previouslyIssuedQuantities->get($id, 0) > 0
        );

        return !$wasAlreadyIssued
            && $this->quantitiesFulfill($requiredQuantities, $requested);
    }

    public function sync(
        CustomerOrder $order,
        ?int $userId = null,
        bool $reevaluateManualCancellation = false
    ): bool {
        $order->refresh();

        if ($order->suratJalanCustomers()->exists()) {
            return (bool)$order->is_selesai;
        }

        if (!$order->is_verified) {
            return false;
        }

        if ($order->selesai_manual === true) {
            if ($order->is_selesai || !$reevaluateManualCancellation) {
                return (bool)$order->is_selesai;
            }
        }

        $fulfilled = $this->isFulfilled($order);
        $changes = [
            'is_selesai' => $fulfilled,
            'selesai_manual' => false,
            'selesai_at' => $fulfilled ? now(env('TIMEZONE_WAKTU', 'Asia/Jakarta')) : null,
            'selesai_by' => $fulfilled ? $userId : null,
        ];

        $order->forceFill($changes)->save();

        return $fulfilled;
    }

    private function integerMap(iterable $values): Collection
    {
        return collect($values)->mapWithKeys(
            fn ($value, $key) => [(int)$key => (int)$value]
        );
    }
}
