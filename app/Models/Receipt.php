<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Recebimento associado a uma única fatura, preservado como histórico imutável.
 *
 * @property int $invoice_id
 * @property int $amount_cents
 * @property CarbonImmutable $received_on
 */
#[Fillable(['invoice_id', 'reference', 'received_on', 'amount_cents', 'method', 'created_by'])]
class Receipt extends Model
{
    /** Uniformiza datas, valores monetários e dados cifrados. */
    protected function casts(): array
    {
        return ['received_on' => 'immutable_date', 'amount_cents' => 'integer'];
    }

    /**
     * Liga o registo à entidade que lhe deu origem.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
