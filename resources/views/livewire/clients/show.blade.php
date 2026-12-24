{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
<div>
    {{-- A ficha apresenta os valores guardados; os campos opcionais em falta são assinalados. --}}
    <a class="management-back" href="{{ route('clients.index') }}" wire:navigate>
        ‹ Todos os clientes
    </a>
    <div class="management-page-heading">
        <div>
            <h1>
                {{ $client->name }}
            </h1>
            <p>
                {{ $client->reference() }}{{ $client->email ? ' · '.$client->email : '' }}
            </p>
        </div>
        <button type="button" class="management-button is-primary" wire:click="edit">
            Editar cliente
        </button>
    </div>
    @if (session()->has('client-message'))
        <div class="management-notice" role="status">
            {{ session('client-message') }}
        </div>
    @endif
    <div class="management-stats">
        <div class="management-card management-stat">
            <span>
                Estado do cliente
            </span>
            <strong>
                {{ \App\Models\Client::STATUSES[$client->status] }}
            </strong>
            <small>
                {{ $client->reference() }}
            </small>
        </div>
        <div class="management-card management-stat">
            <span>
                Prazo de pagamento
            </span>
            <strong>
                {{ $client->payment_terms_days }} dias
            </strong>
            <small>
                {{ $client->payment_terms_days === 0 ? 'Pronto pagamento' : 'Condições acordadas' }}
            </small>
        </div>
        <div class="management-card management-stat">
            <span>
                Serviços ativos
            </span>
            <strong>
                {{ $client->active_services_count }}
            </strong>
            <small>
                Contratos associados
            </small>
        </div>
    </div>
    {{-- Cada separador consulta apenas as entidades pertencentes ao cliente desta ficha. --}}
    <nav class="management-tabs" aria-label="Separadores da ficha do cliente">
        <button type="button" wire:click="$set('tab', 'general')" @class(['is-current' =>
            $tab === 'general']) aria-pressed="{{ $tab === 'general' ? 'true' : 'false' }}">Geral
        </button>
        <button type="button" wire:click="$set('tab', 'services')" @class(['is-current' =>
            $tab === 'services']) aria-pressed="{{ $tab === 'services' ? 'true' : 'false' }}">Serviços
        </button>
        @if (auth()->user()->canManageFinance())
            <button type="button" wire:click="$set('tab', 'account')" @class(['is-current' =>
                $tab === 'account']) aria-pressed="{{ $tab === 'account' ? 'true' : 'false' }}">Conta corrente
            </button>
            <button type="button" wire:click="$set('tab', 'mandates')" @class(['is-current' =>
                $tab === 'mandates']) aria-pressed="{{ $tab === 'mandates' ? 'true' : 'false' }}">Mandatos
            </button>
        @endif
        <button type="button" wire:click="$set('tab', 'sites')" @class(['is-current' =>
            $tab === 'sites']) aria-pressed="{{ $tab === 'sites' ? 'true' : 'false' }}">Sites
        </button>
        <button type="button" wire:click="$set('tab', 'servers')" @class(['is-current' =>
            $tab === 'servers']) aria-pressed="{{ $tab === 'servers' ? 'true' : 'false' }}">Servidores
        </button>
    </nav>
    @if ($tab === 'general')
        <div class="management-detail-grid">
            <section class="management-card management-detail" aria-labelledby="client-data-heading">
                <h2 id="client-data-heading">
                    Dados do cliente
                </h2>
                <dl>
                    <dt>
                        Nome / denominação
                    </dt>
                    <dd>
                        {{ $client->name }}
                    </dd>
                    <dt>
                        Contacto
                    </dt>
                    <dd>
                        {{ $client->contact_name ?: 'A preencher' }}
                    </dd>
                    <dt>
                        E-mail
                    </dt>
                    <dd>
                        {{ $client->email ?: 'A preencher' }}
                    </dd>
                    <dt>
                        Telefone
                    </dt>
                    <dd>
                        {{ $client->phone ?: 'A preencher' }}
                    </dd>
                    <dt>
                        NIF
                    </dt>
                    <dd>
                        {{ $client->tax_id ?: 'A preencher' }}
                    </dd>
                    <dt>
                        Morada fiscal
                    </dt>
                    <dd class="management-address">
                        {{ $client->billing_address ?: 'A preencher' }}
                    </dd>
                </dl>
            </section>
            <section class="management-card management-detail" aria-labelledby="client-finance-heading">
                <h2 id="client-finance-heading">
                    Condições financeiras
                </h2>
                <dl>
                    <dt>
                        Faturação
                    </dt>
                    <dd>
                        {{ \App\Models\Client::BILLING_MODES[$client->billing_mode] }}
                    </dd>
                    <dt>
                        Forma de pagamento preferencial
                    </dt>
                    <dd>
                        {{ \App\Models\Client::PAYMENT_METHODS[$client->payment_method] }}
                    </dd>
                    <dt>
                        Prazo de pagamento
                    </dt>
                    <dd>
                        {{ $client->payment_terms_days === 0 ? 'Pronto pagamento' : $client->payment_terms_days.' dias' }}
                    </dd>
                    <dt>
                        Estado
                    </dt>
                    <dd>
                        <span class="management-badge {{ $client->status === 'active' ? 'is-active' : 'is-inactive' }}">
                            {{ \App\Models\Client::STATUSES[$client->status] }}
                        </span>
                    </dd>
                </dl>
            </section>
        </div>
    @elseif ($tab === 'services')
        <section class="management-card" aria-labelledby="client-services-heading">
            <div class="management-card-heading">
                <h2 id="client-services-heading">
                    Serviços contratados
                </h2>
                @if ($client->status === 'active')
                    <a class="management-button" href="{{ route('services.index', ['cliente' => $client->id, 'novo' => 1]) }}" wire:navigate>
                        + Novo serviço
                    </a>
                @endif
            </div>
            @include('livewire.services.partials.table', ['showClient' => false])
        </section>
    @elseif ($tab === 'account')
        <section class="management-card">
            <div class="management-card-heading">
                <h2>
                    Movimentos · Saldo {{ \App\Support\Euro::format($balance) }}
                </h2>
                <a class="management-button" href="{{ route('accounts.index', ['cliente' => $client->id, 'novo' => 1]) }}" wire:navigate>
                    Registar recebimento
                </a>
            </div>
            <div class="management-table-scroll">
                <table class="management-table management-responsive-table" role="table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col">
                                Data
                            </th>
                            <th scope="col">
                                Documento / descrição
                            </th>
                            <th scope="col">
                                Débito
                            </th>
                            <th scope="col">
                                Crédito
                            </th>
                            <th scope="col">
                                Saldo
                            </th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @forelse ($movements as $movement)
                            <tr role="row">
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Data
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \Carbon\CarbonImmutable::parse($movement->movement_on)->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Documento / descrição
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $movement->reference }}
                                        <small>
                                            {{ $movement->description }}
                                        </small>
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Débito
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Support\Euro::format((int) $movement->debit_cents) }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Crédito
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Support\Euro::format((int) $movement->credit_cents) }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Saldo
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Support\Euro::format((int) $movement->balance_cents) }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr role="row">
                                <td colspan="5" class="management-empty">
                                    Sem movimentos registados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-management-pagination :paginator="$movements" />
        </section>
    @elseif ($tab === 'mandates')
        <section class="management-card">
            <div class="management-card-heading">
                <h2>
                    Autorizações de débito
                </h2>
                <a href="{{ route('direct-debits.index', ['cliente' => $client->id]) }}" class="management-button" wire:navigate>
                    Gerir mandatos
                </a>
            </div>
            <div class="management-table-scroll">
                <table class="management-table management-responsive-table" role="table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col">
                                Referência
                            </th>
                            <th scope="col">
                                IBAN
                            </th>
                            <th scope="col">
                                Assinatura
                            </th>
                            <th scope="col">
                                Estado
                            </th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @forelse ($mandates as $mandate)
                            <tr role="row">
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Referência
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $mandate->reference }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        IBAN
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $mandate->maskedIban() }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Assinatura
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $mandate->signed_on?->format('d/m/Y') ?? 'Por assinar' }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Estado
                                    </span>
                                    <div class="management-cell-value">
                                        {{ ['pending' => 'Pendente', 'valid' => 'Válido', 'revoked' => 'Revogado'][$mandate->status] }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr role="row">
                                <td colspan="4" class="management-empty">
                                    Sem autorizações registadas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-management-pagination :paginator="$mandates" />
        </section>
    @elseif ($tab === 'sites')
        <section class="management-card" aria-labelledby="client-sites-heading">
            <div class="management-card-heading">
                <h2 id="client-sites-heading">
                    Sites
                </h2>
                @if ($client->status === 'active')
                    <a class="management-button" href="{{ route('infrastructure.index', ['cliente' => $client->id, 'aba' => 'sites', 'novo' => 1]) }}" wire:navigate>
                        Novo site
                    </a>
                @endif
            </div>
            @include('livewire.infrastructure.partials.sites-table', ['showClient' => false, 'showServer' => true])
        </section>
    @elseif ($tab === 'servers')
        <section class="management-card" aria-labelledby="client-servers-heading">
            <div class="management-card-heading">
                <h2 id="client-servers-heading">
                    Servidores
                </h2>
                @if ($client->status === 'active')
                    <a class="management-button" href="{{ route('infrastructure.index', ['cliente' => $client->id, 'aba' => 'servers', 'novo' => 1]) }}" wire:navigate>
                        Novo servidor
                    </a>
                @endif
            </div>
            @include('livewire.infrastructure.partials.servers-table', ['showClient' => false])
        </section>
    @endif
    @if ($showForm)
        @include('livewire.clients.partials.form', ['formTitle' => 'Editar cliente', 'submitLabel' => 'Guardar alterações'])
    @endif
</div>
