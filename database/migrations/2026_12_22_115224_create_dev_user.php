<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // Altere esta password antes de executar a migração.
        $password = '1810#passwordDaCoolsis';

        DB::table('users')->insert([
            'name' => 'Coolsis Dev',
            'email' => 'dev@coolsis.pt',
            'password' => Hash::make($password),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('users')->where('email', 'dev@coolsis.pt')->delete();
    }
};
