{{-- O diálogo nativo retém o foco, permite Escape e impede interações com a página por trás. --}}
<dialog class="management-dialog" x-data x-init="$el.showModal()" @cancel.prevent="$wire.closeForm()" aria-labelledby="client-form-title" wire:key="client-form-dialog">
    <form wire:submit="save">
        <div class="management-dialog-heading">
            <h2 id="client-form-title">{{ $formTitle }}</h2>
            <button type="button" class="management-icon-button" wire:click="closeForm" aria-label="Fechar formulário"><x-management-icon name="close" /></button>
        </div>
        <p class="management-form-hint">Os campos assinalados com * são obrigatórios.</p>
        <div class="management-form-grid">
            <div class="management-field">
                <label for="client-name">Nome / denominação *</label>
                <input id="client-name" wire:model="form.name" required maxlength="255" autofocus autocomplete="organization" @error('form.name') aria-invalid="true" aria-describedby="error-name" @enderror>
                @error('form.name') <span class="management-error" id="error-name">{{ $message }}</span> @enderror
            </div>
            <div class="management-field">
                <label for="client-tax-id">NIF</label>
                <input id="client-tax-id" wire:model="form.tax_id" maxlength="32" @error('form.tax_id') aria-invalid="true" aria-describedby="error-tax-id" @enderror>
                @error('form.tax_id') <span class="management-error" id="error-tax-id">{{ $message }}</span> @enderror
            </div>
            <div class="management-field">
                <label for="client-email">E-mail</label>
                <input id="client-email" wire:model="form.email" type="email" maxlength="255" autocomplete="email" @error('form.email') aria-invalid="true" aria-describedby="error-email" @enderror>
                @error('form.email') <span class="management-error" id="error-email">{{ $message }}</span> @enderror
            </div>
            <div class="management-field">
                <label for="client-contact">Contacto</label>
                <input id="client-contact" wire:model="form.contact_name" maxlength="255" autocomplete="name" @error('form.contact_name') aria-invalid="true" @enderror>
                @error('form.contact_name') <span class="management-error">{{ $message }}</span> @enderror
            </div>
            <div class="management-field">
                <label for="client-phone">Telefone</label>
                <input id="client-phone" wire:model="form.phone" type="tel" maxlength="40" autocomplete="tel" @error('form.phone') aria-invalid="true" @enderror>
                @error('form.phone') <span class="management-error">{{ $message }}</span> @enderror
            </div>
            <div class="management-field">
                <label for="client-terms">Prazo de pagamento (dias) *</label>
                <input id="client-terms" wire:model="form.payment_terms_days" type="number" min="0" max="365" step="1" required @error('form.payment_terms_days') aria-invalid="true" @enderror>
                @error('form.payment_terms_days') <span class="management-error">{{ $message }}</span> @enderror
            </div>
            <div class="management-field is-wide">
                <label for="client-address">Morada fiscal</label>
                <textarea id="client-address" wire:model="form.billing_address" rows="2" maxlength="2000" autocomplete="street-address" @error('form.billing_address') aria-invalid="true" @enderror></textarea>
                @error('form.billing_address') <span class="management-error">{{ $message }}</span> @enderror
            </div>
            {{-- As opções usam os mesmos valores permitidos no servidor e no modelo. --}}
            <div class="management-field">
                <label for="client-billing">Faturação *</label>
                <select id="client-billing" wire:model="form.billing_mode">@foreach (\App\Models\Client::BILLING_MODES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                @error('form.billing_mode') <span class="management-error">{{ $message }}</span> @enderror
            </div>
            <div class="management-field">
                <label for="client-payment">Forma de pagamento preferencial *</label>
                <select id="client-payment" wire:model="form.payment_method">@foreach (\App\Models\Client::PAYMENT_METHODS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                @error('form.payment_method') <span class="management-error">{{ $message }}</span> @enderror
            </div>
            <div class="management-field">
                <label for="client-status">Estado *</label>
                <select id="client-status" wire:model="form.status">@foreach (\App\Models\Client::STATUSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                @error('form.status') <span class="management-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="management-dialog-actions">
            <button type="button" class="management-button" wire:click="closeForm">Cancelar</button>
            <button type="submit" class="management-button is-primary" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">{{ $submitLabel }}</span><span wire:loading wire:target="save">A guardar…</span></button>
        </div>
    </form>
</dialog>
