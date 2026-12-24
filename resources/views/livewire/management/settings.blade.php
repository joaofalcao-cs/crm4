<div>
    {{-- Os campos secretos nunca são preenchidos com os valores que já existem na base de dados. --}}
    <div class="management-page-heading">
        <div>
            <h1>
                Configurações
            </h1>
            <p>
                Integrações externas e preparação automática
            </p>
        </div>
    </div>
    @include('livewire.finance.message')
    <form wire:submit="save" class="management-settings-form">
        <section class="management-card management-detail">
            <div class="management-card-heading">
                <h2>
                    API de faturação · TOConline
                </h2>
                <span class="management-badge is-warning">
                    Por ligar
                </span>
            </div>
            <p class="management-form-hint">
                A ligação e a emissão real serão configuradas quando existir acesso à API. Guardar credenciais não ativa comunicação com o fornecedor.
            </p>
            <div class="management-form-grid">
                <div class="management-field">
                    <flux:select wire:model="environment" label="Ambiente previsto">
                        <option value="test">
                            Testes
                        </option>
                        <option value="production">
                            Produção
                        </option>
                    </flux:select>
                </div>
                <div class="management-field">
                    <flux:input wire:model="credential" label="Nova credencial (opcional)" type="password" autocomplete="new-password" />
                </div>
                <div class="management-field is-wide">
                    <flux:checkbox wire:model="clearCredential" label="Remover credencial guardada" />
                    <small>
                        {{ $hasCredential ? 'Existe uma credencial guardada de forma cifrada.' : 'Sem credencial guardada.' }}
                    </small>
                </div>
            </div>
        </section>
        <section class="management-card management-detail">
            <h2>
                Preparação de rascunhos
            </h2>
            <div class="management-form-grid">
                <div class="management-field">
                    <flux:checkbox wire:model="scheduleEnabled" label="Ativar preparação diária de rascunhos vencidos" />
                </div>
                <div class="management-field">
                    <flux:input wire:model="scheduleTime" type="time" label="Hora de preparação · Europe/Lisbon" required />
                </div>
            </div>
            <p class="management-form-hint management-spaced">
                Requer o agendador do Laravel ativo no servidor. A preparação é idempotente e nunca emite faturas.
            </p>
        </section>
        <section class="management-card management-detail">
            <h2>
                Débitos diretos
            </h2>
            <div class="management-form-grid">
                <div class="management-field">
                    <flux:input wire:model="creditorIdentifier" label="Identificador de credor" maxlength="255" />
                </div>
                <div class="management-field">
                    <flux:input wire:model="preparationDay" type="number" min="1" max="28" label="Dia proposto para cobrança mensal" required />
                </div>
                <div class="management-field">
                    <flux:input wire:model="creditorIban" label="Nova conta de cobrança (IBAN)" autocomplete="off" />
                </div>
                <div class="management-field">
                    <flux:checkbox wire:model="clearIban" label="Remover conta de cobrança guardada" />
                    <small>
                        {{ $hasIban ? 'Existe uma conta guardada de forma cifrada.' : 'Sem conta guardada.' }}
                    </small>
                </div>
            </div>
            <div class="management-notice management-spaced">
                A exportação SEPA e a leitura automática de ficheiros bancários dependem do formato acordado com o banco. Os lotes atuais são preparações internas.
            </div>
        </section>
        <section class="management-card management-detail">
            <h2>
                Permissões
            </h2>
            <p>
                Administrador: acesso total. Financeiro: operações, faturação e cobrança. Técnico: clientes, contratos e inventário, sem acesso financeiro.
            </p>
            @error('role')
                <p class="management-error">
                    {{ $message }}
                </p>
            @enderror
            @foreach ($users as $user)
                <div class="management-field management-spaced">
                    <label for="role-{{ $user->id }}">
                        {{ $user->name }}
                    </label>
                    <select id="role-{{ $user->id }}" wire:change="assignRole({{ $user->id }}, $event.target.value)">
                        <option value="administrator" @selected($user->
                            management_role === 'administrator')>Administrador
                        </option>
                        <option value="finance" @selected($user->
                            management_role === 'finance')>Financeiro
                        </option>
                        <option value="technical" @selected($user->
                            management_role === 'technical')>Técnico
                        </option>
                    </select>
                </div>
            @endforeach
        </section>
        <div class="management-dialog-actions">
            <button class="management-button is-primary" type="submit" wire:loading.attr="disabled">
                Guardar configurações
            </button>
        </div>
    </form>
</div>
