<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Espelho de uma fatura já emitida externamente; os valores são guardados em cêntimos.
 *
 * @property int $id
 * @property int $client_id
 * @property int $total_cents
 * @property int $paid_cents
 * @property CarbonImmutable $issued_on
 * @property CarbonImmutable $due_on
 */
#[Fillable(['client_id', 'external_reference', 'description', 'issued_on', 'due_on', 'total_cents', 'paid_cents', 'payment_method', 'created_by'])]
class Invoice extends Model
{
    /** Uniformiza datas, valores monetários e dados cifrados. */
    protected function casts(): array
    {
        return ['issued_on' => 'immutable_date', 'due_on' => 'immutable_date', 'total_cents' => 'integer', 'paid_cents' => 'integer'];
    }

    /**
     * Liga o registo à entidade que lhe deu origem.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Mantém os movimentos dependentes acessíveis sem duplicar dados.
     *
     * @return HasMany<Receipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    /**
     * Mantém os movimentos dependentes acessíveis sem duplicar dados.
     *
     * @return HasMany<DebitItem, $this>
     */
    public function debitItems(): HasMany
    {
        return $this->hasMany(DebitItem::class);
    }

    /** O saldo inclui apenas recebimentos confirmados. */
    public function outstanding(): int
    {
        return $this->total_cents - $this->paid_cents;
    }
}
