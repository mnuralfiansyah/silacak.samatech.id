<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;


// php artisan db:seed --class=ResetPasswordSekolahSeeder
class ResetPasswordSekolahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::whereNotNull('customer_id')->get();

        foreach ($users as $user) {
            $user->password = Hash::make($user->username);
            $user->save();
        }

        $this->command->info("Password direset untuk {$users->count()} user (password = username).");
    }
}