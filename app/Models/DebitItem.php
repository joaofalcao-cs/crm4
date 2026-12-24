<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cobrança individual com resultado bancário independente das restantes linhas do lote. */
#[Fillable(['debit_batch_id', 'invoice_id', 'debit_mandate_id', 'amount_cents', 'status'])]
class DebitItem extends Model
{
    /** Uniformiza datas, valores monetários e dados cifrados. */
    protected function casts(): array
    {
        return ['amount_cents' => 'integer'];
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

    /**
     * Liga o registo à entidade que lhe deu origem.
     *
     * @return BelongsTo<DebitMandate, $this>
     */
    public function mandate(): BelongsTo
    {
        return $this->belongsTo(DebitMandate::class, 'debit_mandate_id');
    }

    /**
     * Liga o registo à entidade que lhe deu origem.
     *
     * @return BelongsTo<DebitBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DebitBatch::class, 'debit_batch_id');
    }
}
