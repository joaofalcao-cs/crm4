{{-- Em telemóvel, os rótulos visuais identificam os campos; os cabeçalhos mantêm a semântica da tabela. --}}
<div>
    {{-- A aplicação prepara rascunhos; nenhum estado local simula emissão fiscal no fornecedor. --}}
    <div class="management-page-heading">
        <div>
            <h1>
                Faturação
            </h1>
            <p>
                Previsão, preparação e documentos emitidos no TOConline
            </p>
        </div>
        <button class="management-button is-primary" wire:click="create('draft')">
            + Rascunho manual
        </button>
    </div>
    @include('livewire.finance.message')
    <div class="management-notice">
        TOConline por ligar. Os rascunhos ficam apenas nesta aplicação e não são enviados nem emitidos.
    </div>
    <nav class="management-tabs" aria-label="Separadores de faturação">
        @foreach (['forecast' => 'A faturar', 'drafts' => 'Rascunhos', 'documents' => 'Documentos', 'schedule' => 'Agendamento'] as $value => $label)
            <button wire:click="$set('tab', '{{ $value }}')" @class(['is-current' =>
                $tab === $value]) aria-pressed="{{ $tab === $value ? 'true' : 'false' }}">{{ $label }}
            </button>
        @endforeach
    </nav>
    @if ($tab === 'forecast')
        <div class="management-field management-month">
            <flux:input type="month" wire:model.live="month" label="Previsão até ao fim do mês" />
        </div>
        <div class="management-stats">
            <div class="management-card management-stat">
                <span>
                    Previsão sem IVA
                </span>
                <strong>
                    {{ \App\Support\Euro::format($forecastTotal) }}
                </strong>
                <small>
                    Inclui serviços vencidos anteriores
                </small>
            </div>
            <div class="management-card management-stat">
                <span>
                    Linhas por preparar
                </span>
                <strong>
                    {{ $forecastCount }}
                </strong>
                <small>
                    Contratos automáticos vigentes
                </small>
            </div>
            <div class="management-card management-stat">
                <span>
                    Integração TOConline
                </span>
                <strong>
                    Por ligar
                </strong>
                <small>
                    Não existe emissão automática
                </small>
            </div>
        </div>
        <section class="management-card">
            <div class="management-card-heading">
                <h2>
                    Previsão de faturação
                </h2>
                <button class="management-button" wire:click="preview" @disabled($forecastCount === 0)>
                    Pré-visualizar preparação
                </button>
            </div>
            <div class="management-table-scroll">
                <table class="management-table management-responsive-table" role="table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col">
                                Serviço
                            </th>
                            <th scope="col">
                                Cliente
                            </th>
                            <th scope="col">
                                Data
                            </th>
                            <th scope="col">
                                Valor sem IVA
                            </th>
                            <th scope="col">
                                Pagamento
                            </th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @forelse ($services as $service)
                            <tr role="row" wire:key="forecast-{{ $service->id }}">
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Serviço
                                    </span>
                                    <div class="management-cell-value">
                                        <a href="{{ route('services.show', $service) }}" wire:navigate>
                                            {{ $service->name }}
                                        </a>
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Cliente
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $service->client->name }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Data
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $service->next_billing_on?->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Valor sem IVA
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $service->formattedPrice() }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Pagamento
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Models\ContractedService::PAYMENT_METHODS[$service->payment_method] }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr role="row">
                                <td colspan="5" class="management-empty">
                                    Sem contratos por preparar neste período.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-management-pagination :paginator="$services" />
        </section>
        <p class="management-form-hint">
            Contratos manuais e horas consumidas exigem apuramento e preparação manual. Preparar não avança a próxima faturação do contrato.
        </p>
    @elseif ($tab === 'drafts')
        <section class="management-card">
            <div class="management-card-heading">
                <h2>
                    Rascunhos locais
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
                                Cliente / descrição
                            </th>
                            <th scope="col">
                                Data
                            </th>
                            <th scope="col">
                                Sem IVA
                            </th>
                            <th scope="col">
                                IVA
                            </th>
                            <th scope="col">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @forelse ($drafts as $draft)
                            <tr role="row">
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Referência
                                    </span>
                                    <div class="management-cell-value">
                                        RASC-{{ $draft->id }}
                                        <small>
                                            Por emitir
                                        </small>
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Cliente / descrição
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $draft->client->name }}
                                        <small>
                                            {{ $draft->description }}
                                        </small>
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Data
                                    </span>
                                    <div class="management-cell-value">
                                        {{ $draft->billing_on->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Sem IVA
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Support\Euro::format($draft->net_cents) }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        IVA
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Support\Euro::format($draft->vat_cents) }}
                                    </div>
                                </td>
                                <td role="cell">
                                    <span class="management-cell-label" aria-hidden="true">
                                        Total
                                    </span>
                                    <div class="management-cell-value">
                                        {{ \App\Support\Euro::format($draft->total_cents) }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr role="row">
                                <td colspan="6" class="management-empty">
                                    Ainda não existem rascunhos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-management-pagination :paginator="$drafts" />
        </section>
    @elseif ($tab === 'documents')
        <section class="management-card">
            <div class="management-card-heading">
                <h2>
                    Faturas externas registadas
                </h2>
                <button class="management-button" wire:click="create('invoice')">
                    Registar fatura externa
                </button>
            </div>
            @include('livewire.finance.invoices-table')
        </section>
    @else
        <section class="management-card management-detail">
            <h2>
                Regras de preparação
            </h2>
            <dl>
                <dt>
                    Execução diária
                </dt>
                <dd>
                    {{ $settings?->schedule_enabled ? 'Ativa' : 'Desativada' }} · {{ $settings?->schedule_time ?? '08:00' }} · Europe/Lisbon
                </dd>
                <dt>
                    Âmbito
                </dt>
                <dd>
                    Contratos automáticos vencidos, dentro da vigência e sem rascunho para a mesma data.
                </dd>
                <dt>
                    Falhas e duplicados
                </dt>
                <dd>
                    Uma transação preserva os registos; repetir a execução não duplica o período preparado.
                </dd>
                <dt>
                    Emissão no TOConline
                </dt>
                <dd>
                    Indisponível até existir acesso à API e ligação validada.
                </dd>
            </dl>
            <a class="management-button" href="{{ route('management.settings') }}" wire:navigate>
                Configurar agendamento
            </a>
            <p class="management-form-hint management-spaced">
                O agendamento requer que o servidor execute o agendador do Laravel a cada minuto.
            </p>
        </section>
    @endif
    <flux:modal name="billing-preview" wire:model.self="showPreview" class="management-record-dialog">
        <h2>
            Confirmar preparação de rascunhos
        </h2>
        <p>
            {{ $forecastCount }} linha(s), {{ \App\Support\Euro::format($forecastTotal) }} sem IVA. Reveja a previsão antes de confirmar.
        </p>
        <div class="management-notice">
            Esta operação não emite faturas nem altera a conta corrente.
        </div>
        <div class="management-dialog-actions">
            <button class="management-button" wire:click="$set('showPreview', false)">
                Cancelar
            </button>
            <button class="management-button is-primary" wire:click="prepare" wire:loading.attr="disabled">
                Preparar rascunhos
            </button>
        </div>
    </flux:modal>
    @include('livewire.finance.record-form', ['mode' => $formMode])
</div>
