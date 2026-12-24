{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
{{-- A contagem agregada de sites evita uma consulta adicional por servidor apresentado. --}}
<div class="management-table-scroll">
    <table class="management-table management-responsive-table" role="table">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col">
                    Hostname
                </th>
                @if ($showClient)
                    <th scope="col">
                        Cliente
                    </th>
                @endif
                <th scope="col">
                    Fornecedor
                </th>
                <th scope="col">
                    Função
                </th>
                <th scope="col">
                    Sites
                </th>
                <th scope="col">
                    Estado
                </th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            @forelse ($inventoryServers as $inventoryServer)
                <tr role="row" wire:key="inventory-server-{{ $inventoryServer->id }}">
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Hostname
                        </span>
                        <div class="management-cell-value">
                            <a href="{{ route('infrastructure.servers.show', $inventoryServer) }}" wire:navigate>
                                {{ $inventoryServer->hostname }}
                            </a>
                            <small>
                                {{ $inventoryServer->ip_address }}
                            </small>
                        </div>
                    </td>
                    @if ($showClient)
                        <td role="cell">
                            <span class="management-cell-label" aria-hidden="true">
                                Cliente
                            </span>
                            <div class="management-cell-value">
                                <a href="{{ route('clients.show', $inventoryServer->client) }}" wire:navigate>
                                    {{ $inventoryServer->client->name }}
                                </a>
                            </div>
                        </td>
                    @endif
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Fornecedor
                        </span>
                        <div class="management-cell-value">
                            {{ $inventoryServer->provider ?: '—' }}
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Função
                        </span>
                        <div class="management-cell-value">
                            {{ $inventoryServer->purpose ?: '—' }}
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Sites
                        </span>
                        <div class="management-cell-value">
                            {{ $inventoryServer->sites_count }}
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Estado
                        </span>
                        <div class="management-cell-value">
                            <span class="management-badge {{ $inventoryServer->status === 'active' ? 'is-active' : 'is-inactive' }}">
                                {{ \App\Models\Server::STATUSES[$inventoryServer->status] }}
                            </span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr role="row">
                    <td colspan="{{ $showClient ? 6 : 5 }}" class="management-empty">
                        <strong>
                            Nenhum servidor encontrado.
                        </strong>
                        <p>
                            Adicione um servidor ou ajuste os filtros da listagem.
                        </p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($inventoryServers->hasPages())
    <div class="management-pagination">
        {{ $inventoryServers->links('components.management-pagination', ['entityLabel' => 'servidores']) }}
    </div>
@endif
