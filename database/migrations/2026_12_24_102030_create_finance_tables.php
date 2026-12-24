<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Separa rascunhos, documentos externos e recebimentos para nunca confundir preparação com emissão fiscal. */
return new class extends Migration
{
    /** As referências únicas e as chaves externas preservam a coerência do histórico financeiro. */
    public function up(): void
    {
        Schema::create('management_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('schedule_enabled')->default(false);
            $table->string('schedule_time', 5)->default('08:00');
            $table->string('environment', 16)->default('test');
            $table->text('api_credential')->nullable();
            $table->string('creditor_identifier')->nullable();
            $table->text('creditor_iban')->nullable();
            $table->unsignedTinyInteger('preparation_day')->default(1);
            $table->timestamps();
        });
        Schema::create('billing_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('contracted_service_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('deduplication_key', 100)->unique();
            $table->date('billing_on');
            $table->string('description');
            $table->unsignedBigInteger('net_cents');
            $table->unsignedBigInteger('vat_cents');
            $table->unsignedBigInteger('total_cents');
            $table->string('payment_method', 24);
            $table->string('source', 16);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('external_reference')->unique();
            $table->string('description');
            $table->date('issued_on');
            $table->date('due_on');
            $table->unsignedBigInteger('total_cents');
            $table->unsignedBigInteger('paid_cents')->default(0);
            $table->string('payment_method', 24);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->date('received_on');
            $table->unsignedBigInteger('amount_cents');
            $table->string('method', 24);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('debit_mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->text('iban');
            $table->string('holder');
            $table->date('signed_on')->nullable();
            $table->string('status', 16)->default('pending');
            $table->timestamps();
        });
        Schema::create('debit_batches', function (Blueprint $table) {
            $table->id();
            $table->date('collection_on');
            $table->string('status', 16)->default('prepared');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('debit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debit_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('debit_mandate_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('status', 16)->default('pending');
            $table->unique(['debit_batch_id', 'invoice_id']);
            $table->timestamps();
        });
    }

    /** A ordem de remoção respeita as dependências entre os registos financeiros. */
    public function down(): void
    {
        foreach (['debit_items', 'debit_batches', 'debit_mandates', 'receipts', 'invoices', 'billing_drafts', 'management_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
