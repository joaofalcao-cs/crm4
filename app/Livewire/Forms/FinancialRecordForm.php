<?php

namespace App\Livewire\Forms;

use App\Models\BillingDraft;
use App\Models\Invoice;
use App\Services\FinanceManager;
use App\Support\Euro;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Partilha validação monetária e titularidade entre os três formulários financeiros. */
class FinancialRecordForm extends Form
{
    public int|string|null $client_id = '';

    public int|string|null $service_id = '';

    public int|string|null $invoice_id = '';

    public string $description = '';

    public string $amount = '';

    public string $vat = '23.00';

    public string $date = '';

    public string $due_on = '';

    public string $reference = '';

    public string $method = 'transfer';

    #[Locked]
    public string $requestKey = '';

    /** Cada abertura cria uma chave estável contra duplo clique e inicializa datas locais. */
    public function prepare(string $clientId = ''): void
    {
        $this->reset();
        $this->client_id = $clientId;
        $this->date = today()->toDateString();
        $this->due_on = today()->addDays(30)->toDateString();
        $this->requestKey = (string) Str::uuid();
    }

    /** Valida os campos comuns antes de converter o montante para cêntimos. */
    private function validateBase(): int
    {
        abort_if($this->requestKey === '', 403);
        $this->validate([
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')],
            'date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'string', 'max:20'],
            'method' => ['required', Rule::in(['transfer', 'direct_debit'])],
        ], ['required' => 'Este campo é obrigatório.', 'exists' => 'O registo selecionado não existe.', 'date_format' => 'Introduza uma data válida.', 'in' => 'Selecione uma opção válida.']);

        return Euro::cents($this->amount, 'form.amount');
    }

    /** Um rascunho manual conserva o IVA separado e não altera o saldo do cliente. */
    public function draft(): void
    {
        $this->vat = str_replace(',', '.', trim($this->vat));
        $net = $this->validateBase();
        $this->validate([
            'description' => ['required', 'string', 'max:255'],
            'vat' => ['required', 'regex:/^\d{1,2}(?:[.,]\d{1,2})?$/D', 'numeric', 'between:0,99.99'],
            'service_id' => ['nullable', 'integer', Rule::exists('contracted_services', 'id')->where('client_id', $this->client_id)],
            'client_id' => [Rule::exists('clients', 'id')->where('status', 'active')],
        ], ['required' => 'Este campo é obrigatório.', 'exists' => 'Escolha um contrato deste cliente ativo.', 'numeric' => 'Introduza o IVA com ponto decimal.']);
        $parts = explode('.', $this->vat);
        $rate = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
        $vat = intdiv($net * $rate + 5000, 10000);
        BillingDraft::firstOrCreate(['deduplication_key' => 'manual-'.$this->requestKey], [
            'client_id' => $this->client_id, 'contracted_service_id' => $this->service_id ?: null,
            'billing_on' => $this->date, 'description' => trim($this->description),
            'net_cents' => $net, 'vat_cents' => $vat, 'total_cents' => $net + $vat,
            'payment_method' => $this->method, 'source' => 'manual', 'created_by' => auth()->user()?->id,
        ]);
    }

    /** Regista o total com IVA de uma fatura externa, sem tentar emiti-la novamente. */
    public function invoice(): void
    {
        $total = $this->validateBase();
        $this->reference = trim($this->reference);
        $this->validate([
            'description' => ['required', 'string', 'max:255'],
            'reference' => ['required', 'string', 'max:255', Rule::unique('invoices', 'external_reference')],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:date'],
            'date' => ['before_or_equal:today'],
        ], ['required' => 'Este campo é obrigatório.', 'unique' => 'Esta fatura já foi registada.', 'after_or_equal' => 'O vencimento não pode anteceder a emissão.', 'before_or_equal' => 'A fatura já deve estar emitida.']);
        app(FinanceManager::class)->recordInvoice([
            'client_id' => $this->client_id, 'external_reference' => $this->reference,
            'description' => trim($this->description), 'issued_on' => $this->date, 'due_on' => $this->due_on,
            'total_cents' => $total, 'payment_method' => $this->method,
        ], auth()->user()?->id);
    }

    /** O servidor confirma a titularidade da fatura e o saldo ainda disponível. */
    public function receipt(): void
    {
        $amount = $this->validateBase();
        $this->validate([
            'invoice_id' => ['required', 'integer', Rule::exists('invoices', 'id')->where('client_id', $this->client_id)],
            'date' => ['before_or_equal:today', 'after_or_equal:'.(Invoice::find($this->invoice_id)?->issued_on?->toDateString() ?? '1900-01-01')],
            'method' => [Rule::in(['transfer'])],
        ], ['exists' => 'Escolha uma fatura deste cliente.', 'required' => 'Escolha a fatura a liquidar.', 'before_or_equal' => 'O recebimento não pode ter data futura.', 'after_or_equal' => 'O recebimento não pode anteceder a fatura.', 'in' => 'O débito direto é confirmado no resultado bancário.']);
        app(FinanceManager::class)->receive((int) $this->invoice_id, (int) $this->client_id, $amount, $this->date, $this->method, 'manual-'.$this->requestKey, auth()->user()?->id);
    }
}
