{{-- Formulário Flux partilhado entre a listagem e a ficha, com validação centralizada no servidor. --}}
<flux:modal name="site-form" wire:model.self="showSiteForm" :closable="false" :dismissible="false" wire:close="closeSiteForm" class="management-record-dialog" aria-labelledby="site-form-heading">
    <form wire:submit="saveSite">
        <div class="management-dialog-heading"><flux:heading level="2" id="site-form-heading">{{ $formTitle }}</flux:heading><button type="button" class="management-icon-button" wire:click="closeSiteForm" aria-label="Fechar formulário"><x-management-icon name="close" /></button></div>
        <p class="management-form-hint">Os campos assinalados com * são obrigatórios.</p>
        <div class="management-form-grid">
            <div class="management-field">
                <flux:select id="site-client" wire:model.live="siteForm.client_id" label="Cliente *" required :disabled="$siteForm->siteId !== null">
                    <option value="">Selecionar cliente</option>
                    @foreach ($clients as $optionClient)
                        @if ($optionClient->status === 'active' || $siteForm->siteId !== null)<option value="{{ $optionClient->id }}">{{ $optionClient->name }}</option>@endif
                    @endforeach
                </flux:select>
            </div>
            <div class="management-field"><flux:input id="site-url" wire:model="siteForm.url" label="URL *" maxlength="2048" required autofocus type="url" /></div>
            <div class="management-field"><flux:input id="site-domain" wire:model="siteForm.domain" label="Domínio associado" maxlength="253" /></div>
            <div class="management-field">
                <flux:select id="site-server" wire:model="siteForm.server_id" label="Servidor">
                    <option value="">Sem servidor associado</option>
                    @foreach ($servers as $optionServer)<option value="{{ $optionServer->id }}">{{ $optionServer->hostname }}{{ $optionServer->status !== 'active' ? ' ('.\App\Models\Server::STATUSES[$optionServer->status].')' : '' }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field">
                <flux:select id="site-status" wire:model="siteForm.status" label="Estado *" required>
                    @foreach (\App\Models\Site::STATUSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field">
                <flux:select id="site-contract" wire:model="siteForm.contracted_service_id" label="Serviço contratado associado">
                    <option value="">Sem serviço associado</option>
                    @foreach ($siteServices as $optionService)<option value="{{ $optionService->id }}">{{ $optionService->name }}{{ $optionService->status !== 'active' ? ' ('.\App\Models\ContractedService::STATUSES[$optionService->status].')' : '' }}</option>@endforeach
                </flux:select>
            </div>
            <div class="management-field is-wide"><flux:textarea id="site-notes" wire:model="siteForm.notes" label="Notas técnicas" rows="3" maxlength="5000" /></div>
        </div>
        <div class="management-dialog-actions"><flux:button type="button" wire:click="closeSiteForm">Cancelar</flux:button><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveSite">{{ $submitLabel }}</flux:button></div>
    </form>
</flux:modal>
