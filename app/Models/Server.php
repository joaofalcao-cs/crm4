<?php

namespace App\Models;

use Database\Factories\ServerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Registo de inventário técnico; guardar alterações não configura nem contacta a infraestrutura real.
 *
 * @property int $id
 * @property int $client_id
 * @property int|null $contracted_service_id
 */
#[Fillable(['client_id', 'contracted_service_id', 'hostname', 'ip_address', 'provider', 'operating_system', 'purpose', 'status', 'notes'])]
class Server extends Model
{
    /** @use HasFactory<ServerFactory> */
    use HasFactory;

    /** Os estados descrevem o inventário e não alteram o estado dos contratos associados. */
    public const STATUSES = ['active' => 'Ativo', 'maintenance' => 'Em manutenção', 'inactive' => 'Inativo'];

    /** Uniformiza os identificadores devolvidos por MySQL e pelos testes. */
    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'contracted_service_id' => 'integer',
        ];
    }

    /**
     * Identifica o titular do registo, distinto do fornecedor de alojamento.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Associação opcional a um contrato do mesmo cliente, sem criar cobranças automaticamente.
     *
     * @return BelongsTo<ContractedService, $this>
     */
    public function contractedService(): BelongsTo
    {
        return $this->belongsTo(ContractedService::class);
    }

    /**
     * Um servidor pode alojar sites de vários clientes, independentemente do seu titular.
     *
     * @return HasMany<Site, $this>
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }
}
