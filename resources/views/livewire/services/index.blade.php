<div>
    {{-- Os separadores filtram a mesma consulta; não existem listas duplicadas por tipo. --}}
    <div class="management-page-heading">
        <div>
            <h1>Serviços</h1>
            <p>Contratos, renovações e periodicidade de faturação</p>
        </div>
        <button type="button" class="management-button is-primary" wire:click="create" @disabled(! $clients->contains('status', 'active'))>+ Novo serviço</button>
    </div>

    @if (! $clients->contains('status', 'active'))
        <div class="management-notice">Crie ou ative um cliente para associar um novo serviço. <a href="{{ route('clients.index') }}" wire:navigate class="management-text-link">Ver clientes →</a></div>
    @endif

    <nav class="management-tabs" aria-label="Filtrar serviços por tipo">
        <button type="button" wire:click="$set('type', '')" @class(['is-current' => $type === '']) aria-pressed="{{ $type === '' ? 'true' : 'false' }}">Todos</button>
        @foreach (\App\Models\ContractedService::TYPES as $value => $label)
            <button type="button" wire:click="$set('type', '{{ $value }}')" @class(['is-current' => $type === $value]) aria-pressed="{{ $type === $value ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </nav>

    <div class="management-service-filters">
        <div class="management-search">
            <x-management-icon name="search" />
            <label for="service-search" class="sr-only">Pesquisar serviços ou clientes</label>
            <input id="service-search" type="search" wire:model.live.debounce.300ms="search" maxlength="255" placeholder="Pesquisar por serviço ou cliente">
        </div>
        <div class="management-field">
            <label for="service-client-filter" class="sr-only">Filtrar por cliente</label>
            <select id="service-client-filter" wire:model.live="clientFilter">
                <option value="">Todos os clientes</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}">{{ $client->name }}{{ $client->status === 'inactive' ? ' (inativo)' : '' }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <section class="management-card" aria-labelledby="services-heading">
        <div class="management-card-heading">
            <h2 id="services-heading">Serviços contratados</h2>
            <span class="management-muted">{{ $services->total() }} {{ $services->total() === 1 ? 'serviço' : 'serviços' }}</span>
        </div>
        @include('livewire.services.partials.table', ['showClient' => true])
    </section>

    {{-- Os componentes Flux já fazem parte do starter kit, incluindo acessibilidade e erros. --}}
    @include('livewire.services.partials.form', ['formTitle' => 'Novo serviço', 'submitLabel' => 'Criar serviço'])
</div>
