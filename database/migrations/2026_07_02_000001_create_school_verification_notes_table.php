<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_verification_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_order_id')
                ->constrained('customer_orders')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('note');
            $table->timestamps();

            $table->index(['customer_order_id', 'created_at']);
        });

        DB::table('customer_orders')
            ->select([
                'id',
                'verified_sekolah_by',
                'verified_sekolah_at',
                'catatan_verifikasi_sekolah',
                'created_at',
                'updated_at',
            ])
            ->whereNotNull('catatan_verifikasi_sekolah')
            ->where('catatan_verifikasi_sekolah', '<>', '')
            ->orderBy('id')
            ->chunkById(500, function ($orders) {
                $notes = [];

                foreach ($orders as $order) {
                    $note = trim((string) $order->catatan_verifikasi_sekolah);
                    if ($note === '') {
                        continue;
                    }

                    $createdAt = $order->verified_sekolah_at
                        ?: $order->updated_at
                        ?: $order->created_at
                        ?: now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));

                    $notes[] = [
                        'customer_order_id' => $order->id,
                        'user_id' => $order->verified_sekolah_by,
                        'note' => $note,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ];
                }

                if ($notes !== []) {
                    DB::table('school_verification_notes')->insert($notes);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_verification_notes');
    }
};
