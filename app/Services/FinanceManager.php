<?php

namespace App\Services;

use App\Models\BillingDraft;
use App\Models\Client;
use App\Models\ContractedService;
use App\Models\DebitBatch;
use App\Models\DebitMandate;
use App\Models\Invoice;
use App\Models\Receipt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Centraliza as regras financeiras usadas pela interface, pelo agendamento e pelos testes. */
class FinanceManager
{
    /**
     * A previsão considera contratos automáticos vigentes e exclui períodos já preparados.
     * Horas consumidas exigem apuramento próprio e não são faturadas como um pacote fixo.
     *
     * @return Builder<ContractedService>
     */
    public function forecast(CarbonImmutable $through): Builder
    {
        return ContractedService::query()->with('client')
            ->where('status', 'active')->where('billing_mode', 'automatic')
            ->whereHas('client', fn (Builder $query) => $query->where('status', 'active'))
            ->whereNotNull('next_billing_on')->whereDate('next_billing_on', '<=', $through->toDateString())
            ->where(fn (Builder $query) => $query->whereNull('starts_on')->orWhereColumn('starts_on', '<=', 'next_billing_on'))
            ->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhereColumn('ends_on', '>=', 'next_billing_on'))
            ->where(fn (Builder $query) => $query->where('type', '<>', 'hours')->orWhere('hours_mode', 'pack'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('billing_drafts')
                ->whereColumn('billing_drafts.contracted_service_id', 'contracted_services.id')
                ->whereColumn('billing_drafts.billing_on', 'contracted_services.next_billing_on'));
    }

    /** Bloqueia os contratos e usa uma referência única por contrato/data para impedir duplicações. */
    public function prepare(CarbonImmutable $through, ?int $userId): int
    {
        return DB::transaction(function () use ($through, $userId): int {
            $created = 0;
            foreach ($this->forecast($through)->orderBy('id')->lockForUpdate()->get() as $service) {
                $net = $service->price_cents;
                $rate = (int) str_replace('.', '', $service->vat_rate);
                $vat = intdiv($net * $rate + 5000, 10000);
                $draft = BillingDraft::firstOrCreate([
                    'deduplication_key' => 'service-'.$service->id.'-'.$service->next_billing_on?->toDateString(),
                ], [
                    'client_id' => $service->client_id,
                    'contracted_service_id' => $service->id,
                    'billing_on' => $service->next_billing_on,
                    'description' => $service->name,
                    'net_cents' => $net, 'vat_cents' => $vat, 'total_cents' => $net + $vat,
                    'payment_method' => $service->payment_method,
                    'source' => 'periodic', 'created_by' => $userId,
                ]);
                $created += (int) $draft->wasRecentlyCreated;
            }

            return $created;
        }, 3);
    }

    /**
     * Regista apenas uma fatura já emitida no fornecedor; não atribui numeração fiscal.
     *
     * @param  array{client_id: int|string|null, external_reference: string, description: string, issued_on: string, due_on: string, payment_method: string, total_cents: int}  $data
     */
    public function recordInvoice(array $data, ?int $userId): Invoice
    {
        return DB::transaction(function () use ($data, $userId): Invoice {
            Client::findOrFail($data['client_id']);
            if (Invoice::where('external_reference', $data['external_reference'])->exists()) {
                throw ValidationException::withMessages(['form.reference' => 'Esta referência de fatura já foi registada.']);
            }

            return Invoice::create($data + ['created_by' => $userId]);
        });
    }

    /** Uma cobrança pendente reserva o saldo até existir um resultado bancário ou cancelamento do lote. */
    public function reserved(Invoice $invoice): bool
    {
        return $invoice->debitItems()->where('status', 'pending')->exists();
    }

    /**
     * O bloqueio da fatura impede pagamentos simultâneos acima do saldo e recibos repetidos.
     * A referência serve também para tornar a reconciliação bancária repetível.
     */
    public function receive(int $invoiceId, int $clientId, int $amount, string $date, string $method, string $reference, ?int $userId, bool $bankResult = false): Receipt
    {
        return DB::transaction(function () use ($invoiceId, $clientId, $amount, $date, $method, $reference, $userId, $bankResult): Receipt {
            $invoice = Invoice::where('client_id', $clientId)->lockForUpdate()->findOrFail($invoiceId);
            $existing = Receipt::where('reference', $reference)->first();
            if ($existing) {
                if ($existing->invoice_id !== $invoiceId || $existing->amount_cents !== $amount || $existing->method !== $method || $existing->received_on->toDateString() !== $date) {
                    throw ValidationException::withMessages(['form.amount' => 'A referência já foi usada noutro recebimento.']);
                }

                return $existing;
            }
            if ($amount <= 0 || $amount > $invoice->outstanding()) {
                throw ValidationException::withMessages(['form.amount' => 'O montante deve ser superior a zero e não pode exceder o saldo da fatura.']);
            }
            if (! $bankResult && $this->reserved($invoice)) {
                throw ValidationException::withMessages(['form.amount' => 'A fatura pertence a um lote pendente. Confirme o resultado bancário ou cancele primeiro o lote.']);
            }
            $receipt = $invoice->receipts()->create([
                'reference' => $reference, 'received_on' => $date, 'amount_cents' => $amount,
                'method' => $method, 'created_by' => $userId,
            ]);
            $invoice->increment('paid_cents', $amount);

            return $receipt;
        }, 3);
    }

    /**
     * Só disponibiliza faturas abertas por débito direto com mandato assinado e sem reserva noutro lote.
     *
     * @return Builder<Invoice>
     */
    public function eligible(CarbonImmutable $collectionOn): Builder
    {
        return Invoice::query()->with('client')->where('payment_method', 'direct_debit')
            ->whereColumn('paid_cents', '<', 'total_cents')->whereDate('issued_on', '<=', $collectionOn->toDateString())
            ->whereHas('client', fn (Builder $query) => $query->where('status', 'active')
                ->whereHas('mandates', fn (Builder $mandates) => $mandates->where('status', 'valid')->whereDate('signed_on', '<=', $collectionOn->toDateString())))
            ->whereDoesntHave('debitItems', fn (Builder $query) => $query->where('status', 'pending'));
    }

    /** Guarda apenas a preparação interna; o envio ao banco continua a ser uma operação externa. */
    public function prepareBatch(CarbonImmutable $date, ?int $userId): DebitBatch
    {
        return DB::transaction(function () use ($date, $userId): DebitBatch {
            $invoices = $this->eligible($date)->orderBy('id')->lockForUpdate()->get();
            if ($invoices->isEmpty()) {
                throw ValidationException::withMessages(['collectionOn' => 'Não existem cobranças elegíveis para esta data.']);
            }
            $batch = DebitBatch::create(['collection_on' => $date, 'created_by' => $userId]);
            foreach ($invoices as $invoice) {
                $mandate = DebitMandate::where('client_id', $invoice->client_id)->where('status', 'valid')
                    ->whereDate('signed_on', '<=', $date->toDateString())->orderBy('id')->lockForUpdate()->firstOrFail();
                $batch->items()->create([
                    'invoice_id' => $invoice->id, 'debit_mandate_id' => $mandate->id,
                    'amount_cents' => $invoice->outstanding(),
                ]);
            }

            return $batch;
        }, 3);
    }

    /**
     * Importa o formato interno id;resultado;data, sem presumir um formato específico de banco.
     * Todas as linhas são validadas numa única transação; uma repetição não cria novos recebimentos.
     */
    public function reconcile(int $batchId, string $csv, ?int $userId): void
    {
        DB::transaction(function () use ($batchId, $csv, $userId): void {
            $batch = DebitBatch::lockForUpdate()->findOrFail($batchId);
            if ($batch->status === 'cancelled') {
                throw ValidationException::withMessages(['results' => 'O lote foi cancelado.']);
            }
            $lines = preg_split('/\R/', trim($csv)) ?: [];
            if ($lines === [] || count($lines) > 500) {
                throw ValidationException::withMessages(['results' => 'Introduza entre 1 e 500 resultados.']);
            }
            $seen = [];
            foreach ($lines as $line) {
                $cells = str_getcsv($line, ';', '"', '');
                if (count($cells) !== 3 || ! ctype_digit($cells[0]) || ! in_array($cells[1], ['paid', 'failed'], true) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $cells[2])) {
                    throw ValidationException::withMessages(['results' => 'Use uma linha por cobrança: ID;paid ou failed;AAAA-MM-DD.']);
                }
                [$id, $status, $date] = $cells;
                $validDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                $item = $batch->items()->lockForUpdate()->find($id);
                if (! $validDate || $validDate->format('Y-m-d') !== $date || $date > CarbonImmutable::today()->toDateString() || $date < $batch->collection_on->toDateString() || ! $item || isset($seen[$id]) || ! in_array($item->status, ['pending', $status], true)) {
                    throw ValidationException::withMessages(['results' => 'Verifique as datas, os identificadores e os resultados já confirmados.']);
                }
                $seen[$id] = true;
                if ($status === 'paid') {
                    $invoice = $item->invoice;
                    $this->receive($invoice->id, $invoice->client_id, $item->amount_cents, $date, 'direct_debit', 'bank-item-'.$item->id, $userId, true);
                }
                $item->update(['status' => $status]);
            }
            $batch->update(['status' => $batch->items()->where('status', 'pending')->exists() ? 'prepared' : 'reconciled']);
        }, 3);
    }

    /** Cancelar um lote sem resultados liberta as faturas para outra forma de recebimento. */
    public function cancelBatch(int $batchId): void
    {
        DB::transaction(function () use ($batchId): void {
            $batch = DebitBatch::lockForUpdate()->findOrFail($batchId);
            if ($batch->status !== 'prepared' || $batch->items()->where('status', '<>', 'pending')->exists()) {
                throw ValidationException::withMessages(['results' => 'Só pode cancelar um lote sem resultados confirmados.']);
            }
            $batch->items()->update(['status' => 'cancelled']);
            $batch->update(['status' => 'cancelled']);
        }, 3);
    }
}
