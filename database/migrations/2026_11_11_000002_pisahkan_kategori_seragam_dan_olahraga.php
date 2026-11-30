<?php

use Database\Seeders\PisahkanKategoriSeragamOlahragaSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new PisahkanKategoriSeragamOlahragaSeeder)->terapkan();
    }

    public function down(): void
    {
        (new PisahkanKategoriSeragamOlahragaSeeder)->batalkan();
    }
};
