<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Separa o inventário técnico dos contratos e protege as referências contra eliminações acidentais. */
return new class extends Migration
{
    /** Cria primeiro os servidores, para que os sites possam referenciá-los por chave externa. */
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('contracted_service_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('hostname', 253)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->string('provider')->nullable();
            $table->string('operating_system')->nullable();
            $table->string('purpose')->nullable();
            $table->string('status', 24)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'status']);
        });

        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('server_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('contracted_service_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('url', 2048);
            $table->string('domain', 253)->nullable();
            $table->string('status', 24)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'status']);
        });
    }

    /** Respeita a dependência entre tabelas ao reverter a estrutura deste módulo. */
    public function down(): void
    {
        Schema::dropIfExists('sites');
        Schema::dropIfExists('servers');
    }
};
