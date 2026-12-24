<div>
    {{-- O estado do inventário é independente do funcionamento real da máquina e dos contratos. --}}
    <a class="management-back" href="{{ route('infrastructure.index', ['aba' => 'servers']) }}" wire:navigate>‹ Todos os servidores</a>
    <div class="management-page-heading"><div><h1>{{ $server->hostname }}</h1><p>Servidor · <a class="management-text-link" href="{{ route('clients.show', $server->client) }}" wire:navigate>{{ $server->client->name }}</a></p></div><button type="button" class="management-button is-primary" wire:click="edit">Editar servidor</button></div>
    @if (session()->has('infrastructure-message'))<div class="management-notice" role="status">{{ session('infrastructure-message') }}</div>@endif
    <div class="management-stats">
        <div class="management-card management-stat"><span>Estado do servidor</span><strong>{{ \App\Models\Server::STATUSES[$server->status] }}</strong><small>Inventário técnico</small></div>
        <div class="management-card management-stat"><span>Sites alojados</span><strong>{{ $sites->total() }}</strong><small>Todos os clientes</small></div>
        <div class="management-card management-stat"><span>Endereço IP</span><strong>{{ $server->ip_address ?: 'Não definido' }}</strong><small>IPv4 ou IPv6</small></div>
    </div>
    <div class="management-detail-grid">
        <section class="management-card management-detail"><h2>Dados do servidor</h2><dl>
            <dt>Hostname</dt><dd>{{ $server->hostname }}</dd><dt>Fornecedor</dt><dd>{{ $server->provider ?: 'Não definido' }}</dd>
            <dt>Sistema operativo</dt><dd>{{ $server->operating_system ?: 'Não definido' }}</dd><dt>Função</dt><dd>{{ $server->purpose ?: 'Não definida' }}</dd>
        </dl></section>
        <section class="management-card management-detail"><h2>Associação e notas</h2><dl>
            <dt>Cliente titular</dt><dd><a class="management-text-link" href="{{ route('clients.show', $server->client) }}" wire:navigate>{{ $server->client->name }}</a></dd>
            <dt>Serviço contratado</dt><dd>@if ($server->contractedService)<a class="management-text-link" href="{{ route('services.show', $server->contractedService) }}" wire:navigate>{{ $server->contractedService->name }}</a>@else Sem serviço associado @endif</dd>
            <dt>Notas técnicas</dt><dd class="management-address">{{ $server->notes ?: 'Sem notas' }}</dd>
        </dl></section>
    </div>
    <section class="management-card management-inventory-section"><div class="management-card-heading"><h2>Sites alojados neste servidor</h2></div>@include('livewire.infrastructure.partials.sites-table', ['showClient' => true, 'showServer' => false])</section>
    @include('livewire.infrastructure.partials.server-form', ['formTitle' => 'Editar servidor', 'submitLabel' => 'Guardar alterações'])
</div>
