<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rascunho local: nunca representa uma fatura emitida nem integra o saldo do cliente.
 *
 * @property CarbonImmutable $billing_on
 */
#[Fillable(['client_id', 'contracted_service_id', 'deduplication_key', 'billing_on', 'description', 'net_cents', 'vat_cents', 'total_cents', 'payment_method', 'source', 'created_by'])]
class BillingDraft extends Model
{
    /** Uniformiza datas, valores monetários e dados cifrados. */
    protected function casts(): array
    {
        return ['billing_on' => 'immutable_date', 'net_cents' => 'integer', 'vat_cents' => 'integer', 'total_cents' => 'integer'];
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
     * Liga o registo à entidade que lhe deu origem.
     *
     * @return BelongsTo<ContractedService, $this>
     */
    public function contractedService(): BelongsTo
    {
        return $this->belongsTo(ContractedService::class);
    }
}
