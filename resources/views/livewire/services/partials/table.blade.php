{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
{{-- A mesma tabela serve a listagem global e o separador de serviços na ficha do cliente. --}}
<div class="management-table-scroll">
    <table class="management-table management-responsive-table" role="table">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col">
                    Serviço
                </th>
                @if ($showClient)
                    <th scope="col">
                        Cliente
                    </th>
                @endif
                <th scope="col">
                    Periodicidade
                </th>
                <th scope="col" class="management-align-right">
                    Valor sem IVA
                </th>
                <th scope="col">
                    Próx. faturação
                </th>
                <th scope="col">
                    Pagamento
                </th>
                <th scope="col">
                    Estado
                </th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            @forelse ($services as $service)
                <tr role="row" wire:key="service-{{ $service->id }}">
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Serviço
                        </span>
                        <div class="management-cell-value">
                            <a href="{{ route('services.show', $service) }}" wire:navigate>
                                {{ $service->name }}
                            </a>
                            <small>
                                {{ \App\Models\ContractedService::TYPES[$service->type] }}
                            </small>
                        </div>
                    </td>
                    @if ($showClient)
                        <td role="cell">
                            <span class="management-cell-label" aria-hidden="true">
                                Cliente
                            </span>
                            <div class="management-cell-value">
                                <a href="{{ route('clients.show', $service->client) }}" wire:navigate>
                                    {{ $service->client->name }}
                                </a>
                            </div>
                        </td>
                    @endif
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Periodicidade
                        </span>
                        <div class="management-cell-value">
                            {{ \App\Models\ContractedService::PERIODICITIES[$service->periodicity] }}
                        </div>
                    </td>
                    <td class="management-align-right" role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Valor sem IVA
                        </span>
                        <div class="management-cell-value">
                            {{ $service->formattedPrice() }}{{ $service->hours_mode === 'consumption' ? ' / h' : '' }}
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Próx. faturação
                        </span>
                        <div class="management-cell-value">
                            {{ $service->next_billing_on?->format('d/m/Y') ?? '—' }}
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Pagamento
                        </span>
                        <div class="management-cell-value">
                            <span class="management-badge {{ $service->payment_method === 'direct_debit' ? 'is-active' : 'is-inactive' }}">
                                {{ \App\Models\ContractedService::PAYMENT_METHODS[$service->payment_method] }}
                            </span>
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Estado
                        </span>
                        <div class="management-cell-value">
                            <span class="management-badge {{ $service->status === 'active' ? 'is-active' : 'is-inactive' }}">
                                {{ \App\Models\ContractedService::STATUSES[$service->status] }}
                            </span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr role="row">
                    <td colspan="{{ $showClient ? 7 : 6 }}" class="management-empty">
                        <strong>
                            Nenhum serviço encontrado.
                        </strong>
                        <p>
                            Adicione um serviço ou ajuste os filtros da listagem.
                        </p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($services->hasPages())
    <div class="management-pagination">
        {{ $services->links('components.management-pagination', ['entityLabel' => 'serviços']) }}
    </div>
@endif
