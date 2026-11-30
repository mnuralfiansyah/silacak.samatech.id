<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perusahaan', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('nama_perusahaan')->default(config('app.company', config('app.name', 'Laravel')));
            $table->text('alamat')->nullable();
            $table->unsignedTinyInteger('singleton_key')->default(1)->unique();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('last_updated_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::table('perusahaan')->insert([
            'id' => 1,
            'nama_perusahaan' => config('app.company', config('app.name', 'Laravel')),
            'alamat' => config('app.address', ''),
            'singleton_key' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('perusahaan');
    }
};
