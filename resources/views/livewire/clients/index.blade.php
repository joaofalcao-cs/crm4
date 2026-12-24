{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
<div>
    {{-- A pesquisa e a paginação consultam a BD; as linhas nunca são dados fixos do protótipo. --}}
    <div class="management-page-heading">
        <div>
            <h1>
                Clientes
            </h1>
            <p>
                Carteira de clientes empresariais
            </p>
        </div>
        <button type="button" class="management-button is-primary" wire:click="create">
            + Novo cliente
        </button>
    </div>
    <div class="management-search">
        <x-management-icon name="search" />
        <label for="client-search" class="sr-only">
            Pesquisar clientes
        </label>
        <input id="client-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Pesquisar por nome, NIF ou contacto" maxlength="255">
        <span wire:loading wire:target="search" role="status">
            A pesquisar…
        </span>
    </div>
    <section class="management-card" aria-labelledby="clients-heading">
        <div class="management-card-heading">
            <h2 id="clients-heading">
                Clientes
            </h2>
            <span class="management-muted">
                {{ $clients->total() }} {{ $clients->total() === 1 ? 'cliente' : 'clientes' }}
            </span>
        </div>
        <div class="management-table-scroll">
            <table class="management-table management-responsive-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">
                            Nome
                        </th>
                        <th scope="col">
                            Serviços ativos
                        </th>
                        <th scope="col">
                            NIF
                        </th>
                        <th scope="col">
                            Contacto
                        </th>
                        <th scope="col">
                            Estado
                        </th>
                        <th scope="col">
                            <span class="sr-only">
                                Ações
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse ($clients as $client)
                        <tr role="row" wire:key="client-{{ $client->id }}">
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Nome
                                </span>
                                <div class="management-cell-value">
                                    <a href="{{ route('clients.show', $client) }}" wire:navigate>
                                        {{ $client->name }}
                                    </a>
                                    <small>
                                        {{ $client->email ?: $client->reference() }}
                                    </small>
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Serviços ativos
                                </span>
                                <div class="management-cell-value">
                                    {{ $client->active_services_count }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    NIF
                                </span>
                                <div class="management-cell-value">
                                    {{ $client->tax_id ?: '—' }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Contacto
                                </span>
                                <div class="management-cell-value">
                                    {{ $client->contact_name ?: '—' }}
                                    <small>
                                        {{ $client->phone }}
                                    </small>
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Estado
                                </span>
                                <div class="management-cell-value">
                                    <span class="management-badge {{ $client->status === 'active' ? 'is-active' : 'is-inactive' }}">
                                        {{ \App\Models\Client::STATUSES[$client->status] }}
                                    </span>
                                </div>
                            </td>
                            <td class="management-align-right" role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Ações
                                </span>
                                <div class="management-cell-value">
                                    <a href="{{ route('clients.show', $client) }}" wire:navigate aria-label="Abrir ficha de {{ $client->name }}">
                                        Ver ficha →
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr role="row">
                            <td colspan="6" class="management-empty">
                                @if ($search !== '')
                                    <strong>
                                        Nenhum cliente encontrado.
                                    </strong>
                                    <p>
                                        Experimente pesquisar por outro nome, NIF ou contacto.
                                    </p>
                                @else
                                    <strong>
                                        Ainda não existem clientes.
                                    </strong>
                                    <p>
                                        Crie o primeiro cliente para começar a organizar a sua carteira.
                                    </p>
                                    <button type="button" class="management-button" wire:click="create">
                                        + Novo cliente
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($clients->hasPages())
            <div class="management-pagination">
                {{ $clients->links('components.management-pagination') }}
            </div>
        @endif
    </section>
    @if ($showForm)
        @include('livewire.clients.partials.form', ['formTitle' => 'Novo cliente', 'submitLabel' => 'Criar cliente'])
    @endif
</div>
