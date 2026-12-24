<?php

namespace App\Models;

use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registo de inventário técnico; guardar alterações não configura nem contacta a infraestrutura real.
 *
 * @property int $id
 * @property int $client_id
 * @property int|null $contracted_service_id
 * @property int|null $server_id
 */
#[Fillable(['client_id', 'server_id', 'contracted_service_id', 'url', 'domain', 'status', 'notes'])]
class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    /** Os estados descrevem o inventário e não alteram o estado dos contratos associados. */
    public const STATUSES = ['active' => 'Ativo', 'development' => 'Em desenvolvimento', 'suspended' => 'Suspenso', 'inactive' => 'Inativo'];

    /** Uniformiza os identificadores devolvidos por MySQL e pelos testes. */
    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'contracted_service_id' => 'integer',
            'server_id' => 'integer',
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
     * O alojamento pode pertencer a outro cliente; a ligação não transfere a titularidade do site.
     *
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /** Apresenta a URL sem o protocolo, conservando o caminho e a capitalização introduzida. */
    public function displayUrl(): string
    {
        return preg_replace('~^https?://~i', '', $this->url) ?? $this->url;
    }
}
