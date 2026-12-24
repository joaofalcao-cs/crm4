<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Guarda os contratos separadamente das futuras faturas e dos registos de consumo. */
return new class extends Migration
{
    /** A chave externa protege o histórico e impede contratos sem um cliente existente. */
    public function up(): void
    {
        Schema::create('contracted_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('type', 24);
            $table->string('periodicity', 24);
            $table->unsignedBigInteger('price_cents')->default(0);
            $table->decimal('vat_rate', 5, 2)->default(23);
            $table->date('next_billing_on')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->date('renewal_on')->nullable();
            $table->string('billing_mode', 24)->default('automatic');
            $table->string('payment_method', 24)->default('transfer');
            $table->string('hours_mode', 24)->nullable();
            $table->decimal('included_hours', 8, 2)->nullable();
            $table->string('status', 24)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'status']);
            $table->index(['type', 'name']);
            $table->index(['status', 'next_billing_on']);
        });
    }

    /** Reverte apenas a estrutura deste módulo, sem alterar os clientes. */
    public function down(): void
    {
        Schema::dropIfExists('contracted_services');
    }
};
