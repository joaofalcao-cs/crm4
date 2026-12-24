<div>
    {{-- Os dois separadores partilham a pesquisa, mas consultam entidades distintas. --}}
    <div class="management-page-heading">
        <div><h1>Sites e servidores</h1><p>Inventário técnico associado aos clientes</p></div>
        @if ($tab === 'sites')
            <button type="button" class="management-button is-primary" wire:click="createSite" @disabled(! $clients->contains('status', 'active'))>Novo site</button>
        @else
            <button type="button" class="management-button is-primary" wire:click="createServer" @disabled(! $clients->contains('status', 'active'))>Novo servidor</button>
        @endif
    </div>

    @if (! $clients->contains('status', 'active'))
        <div class="management-notice">Crie ou ative um cliente para associar novos registos. <a class="management-text-link" href="{{ route('clients.index') }}" wire:navigate>Ver clientes →</a></div>
    @endif

    <nav class="management-tabs" aria-label="Separadores do inventário">
        <button type="button" wire:click="$set('tab', 'sites')" @class(['is-current' => $tab === 'sites']) aria-pressed="{{ $tab === 'sites' ? 'true' : 'false' }}">Sites</button>
        <button type="button" wire:click="$set('tab', 'servers')" @class(['is-current' => $tab === 'servers']) aria-pressed="{{ $tab === 'servers' ? 'true' : 'false' }}">Servidores</button>
    </nav>

    <div class="management-infrastructure-filters">
        <div class="management-search">
            <x-management-icon name="search" />
            <label for="infrastructure-search" class="sr-only">Pesquisar no inventário</label>
            <input id="infrastructure-search" wire:model.live.debounce.300ms="search" type="search" maxlength="255" placeholder="{{ $tab === 'sites' ? 'Pesquisar por URL, domínio ou cliente' : 'Pesquisar por hostname, IP, fornecedor ou cliente' }}">
        </div>
        <div class="management-field">
            <label for="infrastructure-client-filter" class="sr-only">Filtrar por cliente</label>
            <select id="infrastructure-client-filter" wire:model.live="clientFilter">
                <option value="">Todos os clientes</option>
                @foreach ($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}{{ $client->status === 'inactive' ? ' (inativo)' : '' }}</option>@endforeach
            </select>
        </div>
    </div>

    <section class="management-card" aria-labelledby="inventory-heading">
        <div class="management-card-heading"><h2 id="inventory-heading">{{ $tab === 'sites' ? 'Sites' : 'Servidores' }}</h2><span class="management-muted">{{ $records->total() }} {{ $tab === 'sites' ? 'sites' : 'servidores' }}</span></div>
        @if ($tab === 'sites')
            @include('livewire.infrastructure.partials.sites-table', ['sites' => $records, 'showClient' => true, 'showServer' => true])
        @else
            @include('livewire.infrastructure.partials.servers-table', ['inventoryServers' => $records, 'showClient' => true])
        @endif
    </section>

    @include('livewire.infrastructure.partials.site-form', ['formTitle' => 'Novo site', 'submitLabel' => 'Criar site'])
    @include('livewire.infrastructure.partials.server-form', ['formTitle' => 'Novo servidor', 'submitLabel' => 'Criar servidor'])
</div>
