<div>
    {{-- A URL é guardada para consulta e navegação; a aplicação não executa pedidos ao site. --}}
    <a class="management-back" href="{{ route('infrastructure.index') }}" wire:navigate>‹ Todos os sites</a>
    <div class="management-page-heading"><div><h1>{{ $site->displayUrl() }}</h1><p>Site · <a class="management-text-link" href="{{ route('clients.show', $site->client) }}" wire:navigate>{{ $site->client->name }}</a></p></div><button type="button" class="management-button is-primary" wire:click="edit">Editar site</button></div>
    @if (session()->has('infrastructure-message'))<div class="management-notice" role="status">{{ session('infrastructure-message') }}</div>@endif
    <div class="management-stats">
        <div class="management-card management-stat"><span>Estado do site</span><strong>{{ \App\Models\Site::STATUSES[$site->status] }}</strong><small>Inventário técnico</small></div>
        <div class="management-card management-stat"><span>Servidor</span><strong>{{ $site->server?->hostname ?? 'Não associado' }}</strong><small>Alojamento</small></div>
        <div class="management-card management-stat"><span>Domínio associado</span><strong>{{ $site->domain ?: 'Não definido' }}</strong><small>Identificação do domínio</small></div>
    </div>
    <div class="management-detail-grid">
        <section class="management-card management-detail"><h2>Dados do site</h2><dl>
            <dt>URL</dt><dd><a class="management-text-link" href="{{ $site->url }}" target="_blank" rel="noopener noreferrer">{{ $site->url }} ↗</a></dd>
            <dt>Cliente</dt><dd><a class="management-text-link" href="{{ route('clients.show', $site->client) }}" wire:navigate>{{ $site->client->name }}</a></dd>
            <dt>Domínio associado</dt><dd>{{ $site->domain ?: 'Não definido' }}</dd>
            <dt>Estado</dt><dd>{{ \App\Models\Site::STATUSES[$site->status] }}</dd>
        </dl></section>
        <section class="management-card management-detail"><h2>Alojamento e serviço</h2><dl>
            <dt>Servidor</dt><dd>@if ($site->server)<a class="management-text-link" href="{{ route('infrastructure.servers.show', $site->server) }}" wire:navigate>{{ $site->server->hostname }}</a>@else Sem servidor associado @endif</dd>
            <dt>Serviço contratado</dt><dd>@if ($site->contractedService)<a class="management-text-link" href="{{ route('services.show', $site->contractedService) }}" wire:navigate>{{ $site->contractedService->name }}</a>@else Sem serviço associado @endif</dd>
            <dt>Notas técnicas</dt><dd class="management-address">{{ $site->notes ?: 'Sem notas' }}</dd>
        </dl></section>
    </div>
    @include('livewire.infrastructure.partials.site-form', ['formTitle' => 'Editar site', 'submitLabel' => 'Guardar alterações'])
</div>
