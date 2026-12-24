{{-- O modal Flux gere o foco e o Escape; o formulário Livewire concentra a validação no servidor. --}}
<flux:modal name="service-form" wire:model.self="showForm" :closable="false" :dismissible="false" wire:close="closeForm" class="management-service-dialog" aria-labelledby="service-form-heading">
    <form wire:submit="save">
        <div class="management-dialog-heading">
            <h2 id="service-form-heading">{{ $formTitle }}</h2>
            <button type="button" class="management-icon-button" wire:click="closeForm" aria-label="Fechar formulário"><x-management-icon name="close" /></button>
        </div>
        <p class="management-form-hint">Os campos assinalados com * são obrigatórios. Os valores são indicados sem IVA.</p>

        <div class="management-form-grid">
            <div class="management-field"><flux:input id="service-name" wire:model="form.name" label="Designação *" maxlength="255" required autofocus /></div>
            <div class="management-field">
                <flux:select id="service-client" wire:model="form.client_id" label="Cliente *" required :disabled="$form->serviceId !== null">
                    <option value="">Selecionar cliente</option>
                    @foreach ($clients as $client)
                        @if ($client->status === 'active' || $form->serviceId !== null)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endif
                    @endforeach
                </flux:select>
            </div>
            <div class="management-field">
                <flux:select id="service-type" wire:model.live="form.type" label="Tipo de serviço *" required>
                    @foreach (\App\Models\ContractedService::TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field">
                <flux:select id="service-periodicity" wire:model="form.periodicity" label="Periodicidade *" required>
                    @foreach (\App\Models\ContractedService::PERIODICITIES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </flux:select>
            </div>
            @if ($form->type === 'hours')
                <div class="management-field">
                    <flux:select id="service-hours-mode" wire:model.live="form.hours_mode" label="Modalidade de horas *" required>
                        @foreach (\App\Models\ContractedService::HOURS_MODES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </flux:select>
                </div>
                @if ($form->hours_mode === 'pack')
                    <div class="management-field"><flux:input id="service-included-hours" wire:model="form.included_hours" label="Horas do pacote *" inputmode="decimal" required /></div>
                @endif
            @endif
            <div class="management-field"><flux:input id="service-price" wire:model="form.price" :label="$form->type === 'hours' && $form->hours_mode === 'consumption' ? 'Valor por hora sem IVA (€) *' : 'Valor sem IVA (€) *'" inputmode="decimal" required /></div>
            <div class="management-field"><flux:input id="service-vat" wire:model="form.vat_rate" label="IVA (%) *" inputmode="decimal" required /></div>
            <div class="management-field"><flux:input id="service-next-billing" wire:model="form.next_billing_on" label="Próxima faturação" type="date" /></div>
            <div class="management-field"><flux:input id="service-renewal" wire:model="form.renewal_on" label="Data de renovação" type="date" /></div>
            <div class="management-field"><flux:input id="service-start" wire:model="form.starts_on" label="Início do contrato" type="date" /></div>
            <div class="management-field"><flux:input id="service-end" wire:model="form.ends_on" label="Fim do contrato" type="date" /></div>
            <div class="management-field">
                <flux:select id="service-billing-mode" wire:model="form.billing_mode" label="Faturação *" required>
                    @foreach (\App\Models\ContractedService::BILLING_MODES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field">
                <flux:select id="service-payment" wire:model="form.payment_method" label="Pagamento *" required>
                    @foreach (\App\Models\ContractedService::PAYMENT_METHODS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field">
                <flux:select id="service-status" wire:model="form.status" label="Estado *" required>
                    @foreach (\App\Models\ContractedService::STATUSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field is-wide"><flux:textarea id="service-notes" wire:model="form.notes" label="Notas" rows="2" maxlength="5000" /></div>
        </div>

        <div class="management-notice management-form-notice">O débito direto exige uma autorização de pagamento válida no momento da cobrança.</div>
        <div class="management-dialog-actions">
            <flux:button type="button" wire:click="closeForm">Cancelar</flux:button>
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">{{ $submitLabel }}</flux:button>
        </div>
    </form>
</flux:modal>
