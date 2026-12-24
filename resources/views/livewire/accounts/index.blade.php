{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
<div>
    {{-- O saldo resulta de documentos emitidos e recebimentos confirmados, nunca de rascunhos. --}}
    <div class="management-page-heading">
        <div>
            <h1>
                Conta corrente
            </h1>
            <p>
                Saldos, documentos e recebimentos por cliente
            </p>
        </div>
        <button class="management-button is-primary" wire:click="create">
            Registar recebimento
        </button>
    </div>
    @include('livewire.finance.message')
    <div class="management-field management-month">
        <flux:select wire:model.live="clientFilter" label="Cliente">
            <option value="">
                Todos os clientes
            </option>
            @foreach ($clients as $option)
                <option value="{{ $option->id }}">
                    {{ $option->name }}
                </option>
            @endforeach
        </flux:select>
    </div>
    <div class="management-stats">
        <div class="management-card management-stat">
            <span>
                Total a receber
            </span>
            <strong>
                {{ \App\Support\Euro::format($balance) }}
            </strong>
            <small>
                Faturas externas registadas
            </small>
        </div>
        <div class="management-card management-stat">
            <span>
                Recebido
            </span>
            <strong>
                {{ \App\Support\Euro::format($paid) }}
            </strong>
            <small>
                Recebimentos confirmados
            </small>
        </div>
        <div class="management-card management-stat">
            <span>
                Débito direto pendente
            </span>
            <strong>
                {{ \App\Support\Euro::format($pending) }}
            </strong>
            <small>
                Ainda incluído no saldo em aberto
            </small>
        </div>
    </div>
    <section class="management-card">
        <div class="management-card-heading">
            <h2>
                Documentos e saldos
            </h2>
            <a href="{{ route('billing.index', ['aba' => 'documents']) }}" class="management-button" wire:navigate>
                Registar fatura externa
            </a>
        </div>
        @include('livewire.finance.invoices-table')
    </section>
    <section class="management-card management-spaced">
        <div class="management-card-heading">
            <h2>
                Recebimentos
            </h2>
        </div>
        <div class="management-table-scroll">
            <table class="management-table management-responsive-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">
                            Data
                        </th>
                        <th scope="col">
                            Cliente / fatura
                        </th>
                        <th scope="col">
                            Referência interna
                        </th>
                        <th scope="col">
                            Montante
                        </th>
                        <th scope="col">
                            Método
                        </th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse ($receipts as $receipt)
                        <tr role="row">
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Data
                                </span>
                                <div class="management-cell-value">
                                    {{ $receipt->received_on->format('d/m/Y') }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Cliente / fatura
                                </span>
                                <div class="management-cell-value">
                                    {{ $receipt->invoice->client->name }}
                                    <small>
                                        {{ $receipt->invoice->external_reference }}
                                    </small>
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Referência interna
                                </span>
                                <div class="management-cell-value">
                                    REC-{{ $receipt->id }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Montante
                                </span>
                                <div class="management-cell-value">
                                    {{ \App\Support\Euro::format($receipt->amount_cents) }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Método
                                </span>
                                <div class="management-cell-value">
                                    {{ $receipt->method === 'direct_debit' ? 'Débito direto' : 'Transferência' }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr role="row">
                            <td colspan="5" class="management-empty">
                                Ainda não existem recebimentos.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-management-pagination :paginator="$receipts" />
    </section>
    @include('livewire.finance.record-form', ['mode' => 'receipt'])
</div>
