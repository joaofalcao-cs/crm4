<?php

namespace App\Livewire\Forms;

use App\Models\DebitItem;
use App\Models\DebitMandate;
use App\Rules\Iban;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Gere mandatos sem devolver o IBAN completo ao editar uma autorização existente. */
class MandateForm extends Form
{
    #[Locked]
    public ?int $mandateId = null;

    public int|string|null $client_id = '';

    public string $reference = '';

    public string $iban = '';

    public string $holder = '';

    public string $signed_on = '';

    public string $status = 'pending';

    /** O IBAN fica vazio e só é substituído se o utilizador introduzir outro. */
    public function loadMandate(DebitMandate $mandate): void
    {
        $this->reset();
        $this->mandateId = $mandate->id;
        $this->client_id = $mandate->client_id;
        $this->reference = $mandate->reference;
        $this->holder = $mandate->holder;
        $this->signed_on = $mandate->signed_on?->toDateString() ?? '';
        $this->status = $mandate->status;
    }

    /** Não permite alterar autorizações utilizadas em lotes ainda pendentes. */
    public function store(): void
    {
        $this->iban = strtoupper(preg_replace('/\s+/', '', $this->iban) ?? '');
        $this->reference = trim($this->reference);
        $this->validate([
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')],
            'reference' => ['required', 'string', 'max:35', Rule::unique('debit_mandates', 'reference')->ignore($this->mandateId)],
            'iban' => [$this->mandateId ? 'nullable' : 'required', new Iban],
            'holder' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['pending', 'valid', 'revoked'])],
            'signed_on' => ['required_if:status,valid', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], ['required' => 'Este campo é obrigatório.', 'required_if' => 'Uma autorização válida exige data de assinatura.', 'unique' => 'A referência já existe.', 'before_or_equal' => 'A assinatura não pode ter data futura.', 'exists' => 'Selecione um cliente existente.']);
        DB::transaction(function (): void {
            $mandate = $this->mandateId ? DebitMandate::lockForUpdate()->findOrFail($this->mandateId) : new DebitMandate;
            if ($mandate->exists && ($mandate->client_id !== (int) $this->client_id || DebitItem::where('debit_mandate_id', $mandate->id)->where('status', 'pending')->exists())) {
                throw ValidationException::withMessages(['form.reference' => 'O titular não pode ser alterado e um mandato com cobranças pendentes não pode ser editado.']);
            }
            // Uma autorização já usada mantém os dados que identificaram a cobrança no histórico.
            $hasHistory = $mandate->exists && DebitItem::where('debit_mandate_id', $mandate->id)->exists();
            $identityChanged = $mandate->reference !== $this->reference
                || $mandate->holder !== trim($this->holder)
                || ($mandate->signed_on?->toDateString() ?? '') !== $this->signed_on
                || ($this->iban !== '' && $mandate->iban !== $this->iban);
            if ($hasHistory && $identityChanged) {
                throw ValidationException::withMessages(['form.reference' => 'Um mandato já usado conserva os dados originais. Crie outra autorização para uma nova conta ou referência.']);
            }
            $mandate->fill([
                'client_id' => $this->client_id, 'reference' => $this->reference,
                'holder' => trim($this->holder), 'signed_on' => $this->signed_on ?: null, 'status' => $this->status,
            ]);
            if ($this->iban !== '') {
                $mandate->iban = $this->iban;
            }
            $mandate->save();
        }, 3);
    }
}
