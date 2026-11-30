<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        DB::table('notifications')
            ->where('type', 'App\\Notifications\\SchoolVerificationNoteNotification')
            ->orderBy('id')
            ->chunkById(500, function ($notifications) {
                $decoded = $notifications->mapWithKeys(function ($notification) {
                    $data = json_decode($notification->data, true);

                    return [$notification->id => is_array($data) ? $data : []];
                });

                $orderIds = $decoded
                    ->pluck('customer_order_id')
                    ->filter()
                    ->unique();

                $orders = DB::table('customer_orders')
                    ->leftJoin('customers', 'customers.id', '=', 'customer_orders.customer_id')
                    ->whereIn('customer_orders.id', $orderIds)
                    ->get([
                        'customer_orders.id',
                        'customer_orders.customer_id',
                        'customer_orders.nama_customer',
                        'customers.nama_customer as related_customer_name',
                    ])
                    ->keyBy('id');

                foreach ($decoded as $notificationId => $data) {
                    if (! empty($data['customer_id'])) {
                        continue;
                    }

                    $order = $orders->get($data['customer_order_id'] ?? null);
                    if (! $order) {
                        continue;
                    }

                    $data['customer_id'] = $order->customer_id;
                    $data['customer_name'] = $data['customer_name']
                        ?? $order->nama_customer
                        ?? $order->related_customer_name;

                    DB::table('notifications')
                        ->where('id', $notificationId)
                        ->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
                }
            });
    }

    public function down(): void
    {
        // Metadata remains valid when rolling back this data migration.
    }
};
