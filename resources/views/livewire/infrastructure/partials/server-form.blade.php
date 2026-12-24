{{-- Formulário Flux partilhado entre a listagem e a ficha, com validação centralizada no servidor. --}}
<flux:modal name="server-form" wire:model.self="showServerForm" :closable="false" :dismissible="false" wire:close="closeServerForm" class="management-record-dialog" aria-labelledby="server-form-heading">
    <form wire:submit="saveServer">
        <div class="management-dialog-heading"><flux:heading level="2" id="server-form-heading">{{ $formTitle }}</flux:heading><button type="button" class="management-icon-button" wire:click="closeServerForm" aria-label="Fechar formulário"><x-management-icon name="close" /></button></div>
        <p class="management-form-hint">Os campos assinalados com * são obrigatórios.</p>
        <div class="management-form-grid">
            <div class="management-field">
                <flux:select id="server-client" wire:model.live="serverForm.client_id" label="Cliente *" required :disabled="$serverForm->serverId !== null">
                    <option value="">Selecionar cliente</option>
                    @foreach ($clients as $optionClient)
                        @if ($optionClient->status === 'active' || $serverForm->serverId !== null)<option value="{{ $optionClient->id }}">{{ $optionClient->name }}</option>@endif
                    @endforeach
                </flux:select>
            </div>
            <div class="management-field"><flux:input id="server-hostname" wire:model="serverForm.hostname" label="Hostname *" maxlength="253" required autofocus /></div>
            <div class="management-field"><flux:input id="server-ip_address" wire:model="serverForm.ip_address" label="Endereço IP" maxlength="45" /></div>
            <div class="management-field"><flux:input id="server-provider" wire:model="serverForm.provider" label="Fornecedor" maxlength="255" /></div>
            <div class="management-field"><flux:input id="server-operating_system" wire:model="serverForm.operating_system" label="Sistema operativo" maxlength="255" /></div>
            <div class="management-field"><flux:input id="server-purpose" wire:model="serverForm.purpose" label="Função" maxlength="255" /></div>
            <div class="management-field">
                <flux:select id="server-status" wire:model="serverForm.status" label="Estado *" required>
                    @foreach (\App\Models\Server::STATUSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field">
                <flux:select id="server-contract" wire:model="serverForm.contracted_service_id" label="Serviço contratado associado">
                    <option value="">Sem serviço associado</option>
                    @foreach ($serverServices as $optionService)<option value="{{ $optionService->id }}">{{ $optionService->name }}{{ $optionService->status !== 'active' ? ' ('.\App\Models\ContractedService::STATUSES[$optionService->status].')' : '' }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field is-wide"><flux:textarea id="server-notes" wire:model="serverForm.notes" label="Notas técnicas" rows="3" maxlength="5000" /></div>
        </div>
        <div class="management-dialog-actions"><flux:button type="button" wire:click="closeServerForm">Cancelar</flux:button><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveServer">{{ $submitLabel }}</flux:button></div>
    </form>
</flux:modal>
