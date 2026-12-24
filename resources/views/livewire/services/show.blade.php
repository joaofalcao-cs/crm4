<div>
    {{-- A ficha mostra as condições reais do contrato; não antecipa a emissão pelo TOConline. --}}
    <a class="management-back" href="{{ route('services.index') }}" wire:navigate>‹ Todos os serviços</a>
    <div class="management-page-heading">
        <div>
            <h1>{{ $service->name }}</h1>
            <p>{{ \App\Models\ContractedService::TYPES[$service->type] }} · <a class="management-text-link" href="{{ route('clients.show', $service->client) }}" wire:navigate>{{ $service->client->name }}</a></p>
        </div>
        <button type="button" class="management-button is-primary" wire:click="edit">Editar serviço</button>
    </div>

    @if (session()->has('service-message'))<div class="management-notice" role="status">{{ session('service-message') }}</div>@endif

    <div class="management-stats">
        <div class="management-card management-stat">
            <span>{{ $service->hours_mode === 'consumption' ? 'Valor por hora sem IVA' : 'Valor sem IVA' }}</span>
            <strong>{{ $service->formattedPrice() }}</strong>
            <small>{{ \App\Models\ContractedService::PERIODICITIES[$service->periodicity] }}</small>
        </div>
        <div class="management-card management-stat"><span>Próxima faturação</span><strong>{{ $service->next_billing_on?->format('d/m/Y') ?? 'Por definir' }}</strong><small>{{ \App\Models\ContractedService::BILLING_MODES[$service->billing_mode] }}</small></div>
        <div class="management-card management-stat"><span>Estado do serviço</span><strong>{{ \App\Models\ContractedService::STATUSES[$service->status] }}</strong><small>{{ \App\Models\ContractedService::PAYMENT_METHODS[$service->payment_method] }}</small></div>
    </div>

    <div class="management-detail-grid">
        <section class="management-card management-detail" aria-labelledby="contract-heading">
            <h2 id="contract-heading">Contrato e renovação</h2>
            <dl>
                <dt>Cliente</dt><dd><a class="management-text-link" href="{{ route('clients.show', $service->client) }}" wire:navigate>{{ $service->client->name }}</a></dd>
                <dt>Tipo de serviço</dt><dd>{{ \App\Models\ContractedService::TYPES[$service->type] }}</dd>
                <dt>Periodicidade</dt><dd>{{ \App\Models\ContractedService::PERIODICITIES[$service->periodicity] }}</dd>
                <dt>Início do contrato</dt><dd>{{ $service->starts_on?->format('d/m/Y') ?? 'Não definido' }}</dd>
                <dt>Fim do contrato</dt><dd>{{ $service->ends_on?->format('d/m/Y') ?? 'Sem data de fim' }}</dd>
                <dt>Data de renovação</dt><dd>{{ $service->renewal_on?->format('d/m/Y') ?? 'Não definida' }}</dd>
            </dl>
        </section>
        <section class="management-card management-detail" aria-labelledby="billing-heading">
            <h2 id="billing-heading">Condições de faturação</h2>
            <dl>
                <dt>Valor sem IVA{{ $service->hours_mode === 'consumption' ? ' por hora' : '' }}</dt><dd>{{ $service->formattedPrice() }}</dd>
                <dt>Taxa de IVA</dt><dd>{{ str_replace('.', ',', $service->vat_rate) }}%</dd>
                <dt>Faturação</dt><dd>{{ \App\Models\ContractedService::BILLING_MODES[$service->billing_mode] }}</dd>
                <dt>Pagamento</dt><dd>{{ \App\Models\ContractedService::PAYMENT_METHODS[$service->payment_method] }}</dd>
                @if ($service->type === 'hours')
                    <dt>Modalidade de horas</dt><dd>{{ \App\Models\ContractedService::HOURS_MODES[$service->hours_mode] }}</dd>
                    @if ($service->hours_mode === 'pack')<dt>Horas do pacote</dt><dd>{{ str_replace('.', ',', $service->included_hours) }} horas</dd>@endif
                @endif
            </dl>
        </section>
    </div>

    @if ($service->notes)
        <section class="management-card management-detail management-service-notes"><h2>Notas</h2><p class="management-address">{{ $service->notes }}</p></section>
    @endif

    @include('livewire.services.partials.form', ['formTitle' => 'Editar serviço', 'submitLabel' => 'Guardar alterações'])
</div>
