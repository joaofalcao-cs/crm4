{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
{{-- Reutilizada na listagem, na ficha do cliente e na ficha do servidor que aloja os sites. --}}
<div class="management-table-scroll">
    <table class="management-table management-responsive-table" role="table">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col">
                    Site
                </th>
                @if ($showClient)
                    <th scope="col">
                        Cliente
                    </th>
                @endif
                @if ($showServer)
                    <th scope="col">
                        Servidor
                    </th>
                @endif
                <th scope="col">
                    Estado
                </th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            @forelse ($sites as $inventorySite)
                <tr role="row" wire:key="inventory-site-{{ $inventorySite->id }}">
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Site
                        </span>
                        <div class="management-cell-value">
                            <a href="{{ route('infrastructure.sites.show', $inventorySite) }}" wire:navigate>
                                {{ $inventorySite->displayUrl() }}
                            </a>
                            @if ($inventorySite->domain)
                                <small>
                                    {{ $inventorySite->domain }}
                                </small>
                            @endif
                        </div>
                    </td>
                    @if ($showClient)
                        <td role="cell">
                            <span class="management-cell-label" aria-hidden="true">
                                Cliente
                            </span>
                            <div class="management-cell-value">
                                <a href="{{ route('clients.show', $inventorySite->client) }}" wire:navigate>
                                    {{ $inventorySite->client->name }}
                                </a>
                            </div>
                        </td>
                    @endif
                    @if ($showServer)
                        <td role="cell">
                            <span class="management-cell-label" aria-hidden="true">
                                Servidor
                            </span>
                            <div class="management-cell-value">
                                @if ($inventorySite->server)
                                    <a href="{{ route('infrastructure.servers.show', $inventorySite->server) }}" wire:navigate>
                                        {{ $inventorySite->server->hostname }}
                                    </a>
                                @else
                                    —
                                @endif
                            </div>
                        </td>
                    @endif
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Estado
                        </span>
                        <div class="management-cell-value">
                            <span class="management-badge {{ $inventorySite->status === 'active' ? 'is-active' : 'is-inactive' }}">
                                {{ \App\Models\Site::STATUSES[$inventorySite->status] }}
                            </span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr role="row">
                    <td colspan="{{ 2 + (int) $showClient + (int) $showServer }}" class="management-empty">
                        <strong>
                            Nenhum site encontrado.
                        </strong>
                        <p>
                            Adicione um site ou ajuste os filtros da listagem.
                        </p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($sites->hasPages())
    <div class="management-pagination">
        {{ $sites->links('components.management-pagination', ['entityLabel' => 'sites']) }}
    </div>
@endif
