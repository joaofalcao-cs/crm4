<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Preparação interna de cobranças; criar um lote nunca liquida as faturas.
 *
 * @property int $id
 * @property CarbonImmutable $collection_on
 */
#[Fillable(['collection_on', 'status', 'created_by'])]
class DebitBatch extends Model
{
    /** Uniformiza datas, valores monetários e dados cifrados. */
    protected function casts(): array
    {
        return ['collection_on' => 'immutable_date'];
    }

    /**
     * Mantém os movimentos dependentes acessíveis sem duplicar dados.
     *
     * @return HasMany<DebitItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(DebitItem::class);
    }
}
