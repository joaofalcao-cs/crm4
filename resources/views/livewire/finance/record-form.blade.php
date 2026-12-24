{{-- O formulário distingue explicitamente a preparação, o registo de emissão externa e o recebimento. --}}
<flux:modal name="financial-record" wire:model.self="showForm" :closable="false" :dismissible="false" wire:close="closeForm" class="management-record-dialog" aria-labelledby="finance-form-title">
    <form wire:submit="save">
        <div class="management-dialog-heading">
            <h2 id="finance-form-title">
                {{ ['draft' => 'Novo rascunho manual', 'invoice' => 'Registar fatura externa', 'receipt' => 'Registar recebimento'][$mode] }}
            </h2>
            <button type="button" class="management-icon-button" wire:click="closeForm" aria-label="Fechar formulário">
                <x-management-icon name="close" />
            </button>
        </div>
        <p class="management-form-hint">
            {{ $mode === 'draft' ? 'O rascunho não emite uma fatura. Valor sem IVA.' : ($mode === 'invoice' ? 'Registe apenas uma fatura já emitida no TOConline. Introduza o total com IVA.' : 'Confirme um recebimento por transferência. O débito direto é confirmado no resultado bancário.') }}
        </p>
        <div class="management-form-grid">
            <div class="management-field">
                <flux:select wire:model.live="form.client_id" label="Cliente *" required>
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
                <flux:input type="date" wire:model="form.date" label="{{ $mode === 'invoice' ? 'Data de emissão *' : ($mode === 'receipt' ? 'Data de recebimento *' : 'Data prevista *') }}" required />
            </div>
            @if ($mode === 'draft')
                <div class="management-field">
                    <flux:select wire:model="form.service_id" label="Serviço associado">
                        <option value="">
                            Sem contrato associado
                        </option>
                        @foreach ($formServices as $service)
                            <option value="{{ $service->id }}">
                                {{ $service->name }}
                            </option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="management-field">
                    <flux:input wire:model="form.vat" label="IVA (%) *" inputmode="decimal" required />
                </div>
            @elseif ($mode === 'invoice')
                <div class="management-field">
                    <flux:input wire:model="form.reference" label="Referência externa da fatura *" maxlength="255" required placeholder="FT 2026/123" />
                </div>
                <div class="management-field">
                    <flux:input type="date" wire:model="form.due_on" label="Vencimento *" required />
                </div>
            @else
                <div class="management-field is-wide">
                    <flux:select wire:model="form.invoice_id" label="Fatura a liquidar *" required>
                        <option value="">
                            Selecionar fatura deste cliente
                        </option>
                        @foreach ($openInvoices as $invoice)
                            <option value="{{ $invoice->id }}">
                                {{ $invoice->external_reference }} · Saldo {{ \App\Support\Euro::format($invoice->outstanding()) }}
                            </option>
                        @endforeach
                    </flux:select>
                </div>
            @endif
            @if ($mode !== 'receipt')
                <div class="management-field is-wide">
                    <flux:input wire:model="form.description" label="Descrição / período *" maxlength="255" required />
                </div>
            @endif
            <div class="management-field">
                <flux:input wire:model="form.amount" label="{{ $mode === 'draft' ? 'Valor sem IVA (€) *' : 'Montante com IVA (€) *' }}" inputmode="decimal" required />
            </div>
            <div class="management-field">
                <flux:select wire:model="form.method" label="Pagamento *">
                    <option value="transfer">
                        Transferência
                    </option>
                    @if ($mode !== 'receipt')
                        <option value="direct_debit">
                            Débito direto
                        </option>
                    @endif
                </flux:select>
            </div>
        </div>
        <div class="management-dialog-actions">
            <button type="button" class="management-button" wire:click="closeForm">
                Cancelar
            </button>
            <button type="submit" class="management-button is-primary" wire:loading.attr="disabled">
                Guardar {{ $mode === 'draft' ? 'rascunho' : 'registo' }}
            </button>
        </div>
    </form>
</flux:modal>
