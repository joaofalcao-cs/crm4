<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ContractedServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Contrato de um serviço prestado a um cliente, com condições próprias de renovação e cobrança.
 * Guardar um contrato não emite documentos nem cria movimentos na conta corrente.
 * Os tipos documentados correspondem aos valores devolvidos pelas conversões do Eloquent.
 *
 * @property int $id
 * @property int $client_id
 * @property int $price_cents
 * @property string $vat_rate
 * @property string|null $included_hours
 * @property CarbonImmutable|null $next_billing_on
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property CarbonImmutable|null $renewal_on
 */
#[Fillable(['client_id', 'name', 'type', 'periodicity', 'price_cents', 'vat_rate', 'next_billing_on', 'starts_on', 'ends_on', 'renewal_on', 'billing_mode', 'payment_method', 'hours_mode', 'included_hours', 'status', 'notes'])]
class ContractedService extends Model
{
    /** @use HasFactory<ContractedServiceFactory> */
    use HasFactory;

    /** Os tipos organizam as listagens; a periodicidade continua configurável por contrato. */
    public const TYPES = ['domain' => 'Domínio', 'retainer' => 'Avença', 'hours' => 'Horas', 'project' => 'Projeto', 'other' => 'Serviço'];

    /** Intervalos disponíveis para a futura preparação de faturação periódica. */
    public const PERIODICITIES = ['once' => 'Única', 'monthly' => 'Mensal', 'quarterly' => 'Trimestral', 'semiannual' => 'Semestral', 'yearly' => 'Anual'];

    /** A suspensão e o cancelamento preservam o contrato para consulta e histórico. */
    public const STATUSES = ['active' => 'Ativo', 'suspended' => 'Suspenso', 'cancelled' => 'Cancelado'];

    public const BILLING_MODES = ['automatic' => 'Automática', 'manual' => 'Manual'];

    /** Cada serviço define um único método; o débito direto exigirá um mandato válido na cobrança. */
    public const PAYMENT_METHODS = ['transfer' => 'Transferência', 'direct_debit' => 'Débito direto'];

    public const HOURS_MODES = ['pack' => 'Pacote de horas', 'consumption' => 'Horas consumidas'];

    /** Mantém datas sem horas e valores monetários em cêntimos inteiros. */
    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'price_cents' => 'integer',
            'vat_rate' => 'decimal:2',
            'included_hours' => 'decimal:2',
            'next_billing_on' => 'immutable_date',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'renewal_on' => 'immutable_date',
        ];
    }

    /**
     * O cliente não pode ser eliminado enquanto tiver contratos associados.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Converte os cêntimos para o formulário sem fazer operações com números decimais. */
    public function priceForForm(): string
    {
        return intdiv($this->price_cents, 100).'.'.str_pad((string) ($this->price_cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** A formatação serve apenas a apresentação; o valor persistido mantém-se inteiro. */
    public function formattedPrice(): string
    {
        return number_format(intdiv($this->price_cents, 100), 0, ',', '.').','.str_pad((string) ($this->price_cents % 100), 2, '0', STR_PAD_LEFT).' €';
    }

    /**
     * Permite consultar o inventário associado a esta entidade sem duplicar os dados técnicos.
     *
     * @return HasMany<Site, $this>
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    /**
     * Permite consultar o inventário associado a esta entidade sem duplicar os dados técnicos.
     *
     * @return HasMany<Server, $this>
     */
    public function servers(): HasMany
    {
        return $this->hasMany(Server::class);
    }
}
