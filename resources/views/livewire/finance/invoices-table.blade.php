{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
{{-- Apenas documentos emitidos externamente entram nesta tabela e no saldo financeiro. --}}
<div class="management-table-scroll">
    <table class="management-table management-responsive-table" role="table">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col">
                    Documento
                </th>
                <th scope="col">
                    Cliente
                </th>
                <th scope="col">
                    Emissão / vencimento
                </th>
                <th scope="col" class="management-align-right">
                    Total
                </th>
                <th scope="col" class="management-align-right">
                    Saldo
                </th>
                <th scope="col">
                    Estado
                </th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            @forelse ($invoices as $invoice)
                <tr role="row" wire:key="invoice-{{ $invoice->id }}">
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Documento
                        </span>
                        <div class="management-cell-value">
                            {{ $invoice->external_reference }}
                            <small>
                                {{ $invoice->description }}
                            </small>
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Cliente
                        </span>
                        <div class="management-cell-value">
                            <a href="{{ route('clients.show', $invoice->client_id) }}" wire:navigate>
                                {{ $invoice->client->name }}
                            </a>
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Emissão / vencimento
                        </span>
                        <div class="management-cell-value">
                            {{ $invoice->issued_on->format('d/m/Y') }}
                            <small>
                                {{ $invoice->due_on->format('d/m/Y') }}
                            </small>
                        </div>
                    </td>
                    <td class="management-align-right" role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Total
                        </span>
                        <div class="management-cell-value">
                            {{ \App\Support\Euro::format($invoice->total_cents) }}
                        </div>
                    </td>
                    <td class="management-align-right" role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Saldo
                        </span>
                        <div class="management-cell-value">
                            {{ \App\Support\Euro::format($invoice->outstanding()) }}
                        </div>
                    </td>
                    <td role="cell">
                        <span class="management-cell-label" aria-hidden="true">
                            Estado
                        </span>
                        <div class="management-cell-value">
                            <span class="management-badge {{ $invoice->outstanding() === 0 ? 'is-active' : 'is-warning' }}">
                                {{ $invoice->outstanding() === 0 ? 'Pago' : ($invoice->paid_cents > 0 ? 'Parcial' : 'Em aberto') }}
                            </span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr role="row">
                    <td colspan="6" class="management-empty">
                        Ainda não existem faturas externas registadas.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($invoices instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
    <x-management-pagination :paginator="$invoices" />
@endif
