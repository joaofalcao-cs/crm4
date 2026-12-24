<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Autorização de cobrança; o IBAN é cifrado na base de dados e ocultado na serialização.
 *
 * @property int $id
 * @property int $client_id
 * @property CarbonImmutable|null $signed_on
 */
#[Fillable(['client_id', 'reference', 'iban', 'holder', 'signed_on', 'status'])]
class DebitMandate extends Model
{
    /** Protege os campos sensíveis quando o modelo é serializado. */
    protected $hidden = ['iban'];

    /** Uniformiza datas, valores monetários e dados cifrados. */
    protected function casts(): array
    {
        return ['iban' => 'encrypted', 'signed_on' => 'immutable_date'];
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

    /** A listagem apresenta apenas os últimos quatro caracteres da conta. */
    public function maskedIban(): string
    {
        return '•••• •••• '.substr($this->iban, -4);
    }
}
