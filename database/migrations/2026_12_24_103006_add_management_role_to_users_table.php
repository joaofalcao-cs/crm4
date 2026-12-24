<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Introduz perfis internos sem abrir o registo público ou alterar palavras-passe. */
return new class extends Migration
{
    /** Preserva o acesso atual dos utilizadores existentes; novas contas começam com acesso técnico. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('management_role', 24)->default('technical');
        });
        DB::table('users')->update(['management_role' => 'administrator']);
    }

    /** Remove apenas a classificação interna quando a migração é revertida. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('management_role');
        });
    }
};
