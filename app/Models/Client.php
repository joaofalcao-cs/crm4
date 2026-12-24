<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Representa a entidade cliente, independente do utilizador que entra na aplicação.
 * Os contratos pertencem a esta entidade; os movimentos financeiros serão adicionados no respetivo módulo.
 */
#[Fillable(['name', 'tax_id', 'email', 'contact_name', 'phone', 'billing_address', 'payment_terms_days', 'billing_mode', 'payment_method', 'status'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    /** Estados permitidos; desativar preserva a ficha e o futuro histórico financeiro. */
    public const STATUSES = ['active' => 'Ativo', 'inactive' => 'Inativo'];

    /** Define se a futura faturação deve separar ou agrupar os serviços do cliente. */
    public const BILLING_MODES = ['per_service' => 'Por serviço', 'grouped' => 'Agrupada'];

    /** É uma preferência de cobrança; não substitui a autorização de débito direto. */
    public const PAYMENT_METHODS = ['transfer' => 'Transferência', 'direct_debit' => 'Débito direto', 'mixed' => 'Débito direto / Transferência'];

    /** Mantém o prazo como inteiro e evita conversões diferentes entre MySQL e os testes. */
    protected function casts(): array
    {
        return ['payment_terms_days' => 'integer'];
    }

    /**
     * Liga a ficha aos seus contratos sem misturar os dados fiscais com as condições de cada serviço.
     *
     * @return HasMany<ContractedService, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(ContractedService::class);
    }

    /** A referência usa a chave da BD, evitando colisões ao criar clientes em simultâneo. */
    public function reference(): string
    {
        return 'CL-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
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

    /**
     * Consulta os documentos já emitidos externamente que integram a conta corrente.
     *
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Consulta as autorizações sem expor o IBAN na listagem do cliente.
     *
     * @return HasMany<DebitMandate, $this>
     */
    public function mandates(): HasMany
    {
        return $this->hasMany(DebitMandate::class);
    }
}
