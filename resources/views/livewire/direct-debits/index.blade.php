{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
<div>
    {{-- A preparação não constitui envio ao banco; só resultados confirmados originam recebimentos. --}}
    <div class="management-page-heading">
        <div>
            <h1>
                Débitos diretos
            </h1>
            <p>
                Mandatos, preparação de lotes e reconciliação bancária
            </p>
        </div>
        <button class="management-button is-primary" wire:click="preview">
            Pré-visualizar lote
        </button>
    </div>
    @include('livewire.finance.message')
    <div class="management-form-grid">
        <div class="management-field">
            <flux:input type="date" wire:model.live="collectionOn" label="Data de cobrança do lote global" />
        </div>
        <div class="management-field">
            <flux:select wire:model.live="clientFilter" label="Filtrar mandatos por cliente">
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
    </div>
    <div class="management-stats">
        <div class="management-card management-stat">
            <span>
                Total elegível
            </span>
            <strong>
                {{ \App\Support\Euro::format($eligibleTotal) }}
            </strong>
            <small>
                Faturas ainda em aberto
            </small>
        </div>
        <div class="management-card management-stat">
            <span>
                Cobranças elegíveis
            </span>
            <strong>
                {{ $eligible->total() }}
            </strong>
            <small>
                Com mandato válido e assinado
            </small>
        </div>
        <div class="management-card management-stat">
            <span>
                Exportação bancária
            </span>
            <strong>
                Por validar
            </strong>
            <small>
                Preparação interna, sem ficheiro SEPA
            </small>
        </div>
    </div>
    <section class="management-card">
        <div class="management-card-heading">
            <h2>
                Cobranças elegíveis
            </h2>
        </div>
        <div class="management-table-scroll">
            <table class="management-table management-responsive-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">
                            Cliente
                        </th>
                        <th scope="col">
                            Documento
                        </th>
                        <th scope="col">
                            Vencimento
                        </th>
                        <th scope="col">
                            Saldo
                        </th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse ($eligible as $invoice)
                        <tr role="row">
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Cliente
                                </span>
                                <div class="management-cell-value">
                                    {{ $invoice->client->name }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Documento
                                </span>
                                <div class="management-cell-value">
                                    {{ $invoice->external_reference }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Vencimento
                                </span>
                                <div class="management-cell-value">
                                    {{ $invoice->due_on->format('d/m/Y') }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Saldo
                                </span>
                                <div class="management-cell-value">
                                    {{ \App\Support\Euro::format($invoice->outstanding()) }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr role="row">
                            <td colspan="4" class="management-empty">
                                Sem cobranças elegíveis para esta data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-management-pagination :paginator="$eligible" />
    </section>
    <section class="management-card management-spaced">
        <div class="management-card-heading">
            <h2>
                Lotes internos
            </h2>
        </div>
        <div class="management-table-scroll">
            <table class="management-table management-responsive-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">
                            Referência
                        </th>
                        <th scope="col">
                            Data de cobrança
                        </th>
                        <th scope="col">
                            Total
                        </th>
                        <th scope="col">
                            Estado
                        </th>
                        <th scope="col">
                            Resultados
                        </th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse ($batches as $item)
                        <tr role="row">
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Referência
                                </span>
                                <div class="management-cell-value">
                                    LOT-{{ $item->id }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Data de cobrança
                                </span>
                                <div class="management-cell-value">
                                    {{ $item->collection_on->format('d/m/Y') }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Total
                                </span>
                                <div class="management-cell-value">
                                    {{ \App\Support\Euro::format((int) $item->items_sum_amount_cents) }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Estado
                                </span>
                                <div class="management-cell-value">
                                    {{ ['prepared' => 'Em preparação', 'reconciled' => 'Reconciliado', 'cancelled' => 'Cancelado'][$item->status] }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Resultados
                                </span>
                                <div class="management-cell-value">
                                    <button class="management-button" wire:click="openBatch({{ $item->id }})">
                                        Consultar / confirmar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr role="row">
                            <td colspan="5" class="management-empty">
                                Ainda não existem lotes preparados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-management-pagination :paginator="$batches" />
    </section>
    <section class="management-card management-spaced">
        <div class="management-card-heading">
            <h2>
                Autorizações de débito
            </h2>
            <button class="management-button" wire:click="create">
                + Mandato
            </button>
        </div>
        <div class="management-table-scroll">
            <table class="management-table management-responsive-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">
                            Cliente
                        </th>
                        <th scope="col">
                            Mandato
                        </th>
                        <th scope="col">
                            IBAN
                        </th>
                        <th scope="col">
                            Estado
                        </th>
                        <th scope="col">
                            Ações
                        </th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse ($mandates as $mandate)
                        <tr role="row">
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Cliente
                                </span>
                                <div class="management-cell-value">
                                    {{ $mandate->client->name }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Mandato
                                </span>
                                <div class="management-cell-value">
                                    {{ $mandate->reference }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    IBAN
                                </span>
                                <div class="management-cell-value">
                                    {{ $mandate->maskedIban() }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Estado
                                </span>
                                <div class="management-cell-value">
                                    {{ ['pending' => 'Pendente', 'valid' => 'Válido', 'revoked' => 'Revogado'][$mandate->status] }}
                                </div>
                            </td>
                            <td role="cell">
                                <span class="management-cell-label" aria-hidden="true">
                                    Ações
                                </span>
                                <div class="management-cell-value">
                                    <button class="management-button" wire:click="editMandate({{ $mandate->id }})">
                                        Editar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr role="row">
                            <td colspan="5" class="management-empty">
                                Sem autorizações registadas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-management-pagination :paginator="$mandates" />
    </section>
    <div class="management-notice management-spaced">
        Um lote preparado não liquida automaticamente as faturas. Os recebimentos são lançados apenas após confirmação bancária.
    </div>
    <flux:modal name="debit-preview" wire:model.self="showPreview" class="management-record-dialog">
        <h2>
            Preparar lote interno
        </h2>
        <p>
            {{ $eligible->total() }} cobrança(s) · {{ \App\Support\Euro::format($eligibleTotal) }} · {{ $collectionOn }}
        </p>
        <p>
            Os saldos ficam reservados neste lote. Não é gerado nem enviado um ficheiro bancário.
        </p>
        <div class="management-dialog-actions">
            <button class="management-button" wire:click="$set('showPreview', false)">
                Cancelar
            </button>
            <button class="management-button is-primary" wire:click="prepare" wire:loading.attr="disabled">
                Confirmar preparação
            </button>
        </div>
    </flux:modal>
    @if ($batch)
        <section class="management-card management-detail management-spaced">
            <div class="management-card-heading">
                <h2>
                    Lote LOT-{{ $batch->id }} · Resultados bancários
                </h2>
                <button class="management-button" wire:click="closeBatch">
                    Fechar consulta
                </button>
            </div>
            <div class="management-table-scroll">
                <table class="management-table management-responsive-table" role="table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col">
                                ID da cobrança
                            </th>
                            <th scope="col">
                                Fatura / cliente
                            </th>
                            <th scope="col">
                                Mandato
                            </th>
                            <th scope="col">
                                Montante
                            </th>
                            <th scope="col">
                                Resultado
                            </th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($batch->items as $item)
                            <tr role="row">
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        ID da cobrança
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $item->id }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Fatura / cliente
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $item->invoice->external_reference }}
                                        <small>
                                            {{ $item->invoice->client->name }}
                                        </small>
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Mandato
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $item->mandate->reference }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Montante
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Support\Euro::format($item->amount_cents) }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Resultado
                                    </span>
                                    <div class="management-cell-value">
                                        {{ ['pending' => 'Pendente', 'paid' => 'Pago', 'failed' => 'Recusado', 'cancelled' => 'Cancelado'][$item->status] }}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($batch->status !== 'cancelled')
                <p class="management-form-hint management-spaced">
                    Confirme apenas resultados já verificados no banco. Formato interno: ID da cobrança;paid ou failed;AAAA-MM-DD. Uma linha por resultado, sem cabeçalho. Não aceita diretamente ficheiros de bancos.
                </p>
                <form wire:submit="importResults">
                    <div class="management-field">
                        <flux:textarea wire:model="results" label="Resultados confirmados" rows="4" placeholder="1;paid;2026-12-24" required />
                    </div>
                    <div class="management-dialog-actions">
                        @if ($batch->status === 'prepared')
                            <button type="button" class="management-button" wire:click="cancelBatch" wire:confirm="Confirmas que este lote não tem resultados e pode ser cancelado?">
                                Cancelar lote
                            </button>
                        @endif
                        <button type="submit" class="management-button is-primary" wire:confirm="Confirmas que estes resultados foram verificados no banco? As linhas pagas vão criar recebimentos." wire:loading.attr="disabled">
                            Confirmar resultados
                        </button>
                    </div>
                </form>
            @endif
            @error('results')
                <p class="management-error">
                    {{ $message }}
                </p>
            @enderror
        </section>
    @endif
    <flux:modal name="mandate-form" wire:model.self="showForm" :closable="false" :dismissible="false" wire:close="closeForm" class="management-record-dialog">
        <form wire:submit="save">
            <div class="management-dialog-heading">
                <h2>
                    {{ $form->mandateId ? 'Editar autorização' : 'Autorização de débito direto' }}
                </h2>
                <button type="button" class="management-icon-button" wire:click="closeForm" aria-label="Fechar formulário">
                    <x-management-icon name="close" />
                </button>
            </div>
            <div class="management-form-grid">
                <div class="management-field">
                    <flux:select wire:model="form.client_id" label="Cliente *" :disabled="$form->mandateId !== null" required>
                        <option value="">
                            Selecionar cliente
                        </option>
                        @foreach ($clients as $option)
                            <option value="{{ $option->id }}">
                                {{ $option->name }}
                            </option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="management-field">
                    <flux:input wire:model="form.reference" label="Referência do mandato *" maxlength="35" required />
                </div>
                <div class="management-field">
                    <flux:input wire:model="form.iban" label="{{ $form->mandateId ? 'Novo IBAN (vazio conserva o atual)' : 'IBAN *' }}" maxlength="42" autocomplete="off" />
                </div>
                <div class="management-field">
                    <flux:input wire:model="form.holder" label="Titular da conta *" required maxlength="255" />
                </div>
                <div class="management-field">
                    <flux:input wire:model="form.signed_on" label="Data de assinatura" type="date" />
                </div>
                <div class="management-field">
                    <flux:select wire:model="form.status" label="Estado">
                        <option value="pending">
                            Pendente
                        </option>
                        <option value="valid">
                            Válido
                        </option>
                        <option value="revoked">
                            Revogado
                        </option>
                    </flux:select>
                </div>
            </div>
            <div class="management-dialog-actions">
                <button type="button" class="management-button" wire:click="closeForm">
                    Cancelar
                </button>
                <button class="management-button is-primary" type="submit" wire:loading.attr="disabled">
                    Guardar autorização
                </button>
            </div>
        </form>
    </flux:modal>
</div>
