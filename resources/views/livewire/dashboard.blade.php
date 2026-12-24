<div>
    {{-- Todos os indicadores consultam dados reais; um saldo vazio é apresentado como zero. --}}
    <div class="management-page-heading">
        <div>
            <h1>
                Visão geral
            </h1>
            <p>
                Clientes, serviços e situação financeira
            </p>
        </div>
        @if ($canManageFinance)
            <a href="{{ route('billing.index') }}" wire:navigate class="management-button is-primary">
                Ir para faturação →
            </a>
        @endif
    </div>
    <div class="management-stats">
        <div class="management-card management-stat">
            <span>
                Clientes ativos
            </span>
            <strong>
                {{ $clientsCount }}
            </strong>
            <small>
                {{ $servicesCount }} serviços ativos
            </small>
        </div>
        @if ($canManageFinance)
            <div class="management-card management-stat">
                <span>
                    A preparar até ao fim do mês
                </span>
                <strong>
                    {{ \App\Support\Euro::format($forecast) }}
                </strong>
                <small>
                    Valor sem IVA · inclui vencidos
                </small>
            </div>
            <div class="management-card management-stat">
                <span>
                    Total a receber
                </span>
                <strong>
                    {{ \App\Support\Euro::format($balance) }}
                </strong>
                <small>
                    {{ \App\Support\Euro::format($pending) }} em lotes pendentes
                </small>
            </div>
        @endif
    </div>
    @if ($canManageFinance)
        <section class="management-card">
            <div class="management-card-heading">
                <h2>
                    Documentos recentes
                </h2>
                <a href="{{ route('accounts.index') }}" wire:navigate class="management-button">
                    Ver conta corrente
                </a>
            </div>
            @include('livewire.finance.invoices-table', ['invoices' => $recentInvoices])
        </section>
    @endif
    <div class="management-detail-grid management-spaced">
        <section class="management-card management-detail">
            <h2>
                Operações
            </h2>
            <p>
                Consulte os contratos, as próximas datas de faturação e o inventário técnico.
            </p>
            <a class="management-text-link" href="{{ route('services.index') }}" wire:navigate>
                Consultar serviços →
            </a>
        </section>
        <section class="management-card management-detail">
            <h2>
                TOConline
            </h2>
            <p>
                A ligação à API aguarda configuração. Os rascunhos locais não representam faturas emitidas.
            </p>
            @if (auth()->user()->isManagementAdministrator())
                <a class="management-text-link" href="{{ route('management.settings') }}" wire:navigate>
                    Ver configurações →
                </a>
            @endif
        </section>
    </div>
</div>
