<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cria apenas a estrutura de clientes; não introduz dados de demonstração nem emite documentos. */
return new class extends Migration
{
    /** Os dados fiscais são opcionais na abertura da ficha e poderão ser exigidos na faturação. */
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tax_id', 32)->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('billing_address')->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->string('billing_mode', 24)->default('per_service');
            $table->string('payment_method', 24)->default('transfer');
            $table->string('status', 16)->default('active')->index();
            $table->timestamps();
            $table->index('name');
        });
    }

    /** A reversão elimina a tabela, pelo que só deve ser usada antes de existirem dados a preservar. */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
