<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        // Satu BAST boleh punya beberapa dokumen (PDF atau foto), menggantikan kolom dokumen tunggal.
        Schema::create('bast_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_id')->constrained('basts')->cascadeOnDelete();
            $table->string('path');
            $table->string('nama');
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->unsignedSmallInteger('urutan')->default(1);

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('last_updated_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['bast_id', 'urutan']);
        });

        // Dokumen tunggal yang sudah tersimpan dipindah jadi dokumen pertama BAST-nya, filenya tidak disentuh.
        $disk = Storage::disk('public');
        DB::table('basts')->whereNotNull('dokumen_path')->where('dokumen_path', '!=', '')->orderBy('id')
            ->each(function ($bast) use ($disk) {
                DB::table('bast_dokumens')->insert([
                    'bast_id' => $bast->id,
                    'path' => $bast->dokumen_path,
                    'nama' => $bast->dokumen_nama ?: basename($bast->dokumen_path),
                    'ukuran' => $disk->exists($bast->dokumen_path) ? $disk->size($bast->dokumen_path) : 0,
                    'urutan' => 1,
                    'created_by' => $bast->created_by,
                    'last_updated_by' => $bast->last_updated_by,
                    'created_at' => $bast->created_at,
                    'updated_at' => $bast->updated_at,
                ]);
            });

        Schema::table('basts', function (Blueprint $table) {
            $table->dropColumn(['dokumen_path', 'dokumen_nama']);
        });
    }

    public function down(): void
    {
        Schema::table('basts', function (Blueprint $table) {
            $table->string('dokumen_path')->nullable()->after('diterima_oleh');
            $table->string('dokumen_nama')->nullable()->after('dokumen_path');
        });

        // Skema lama hanya muat satu dokumen: dokumen pertama tiap BAST dikembalikan ke kolomnya.
        DB::table('bast_dokumens')->orderBy('bast_id')->orderBy('urutan')->orderBy('id')->get()
            ->unique('bast_id')
            ->each(fn ($dokumen) => DB::table('basts')->where('id', $dokumen->bast_id)->update([
                'dokumen_path' => $dokumen->path,
                'dokumen_nama' => $dokumen->nama,
            ]));

        Schema::dropIfExists('bast_dokumens');
    }
};
