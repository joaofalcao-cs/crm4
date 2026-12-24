<?php

namespace App\Livewire\Billing;

use App\Livewire\Forms\FinancialRecordForm;
use App\Models\BillingDraft;
use App\Models\Client;
use App\Models\ContractedService;
use App\Models\Invoice;
use App\Models\ManagementSetting;
use App\Services\FinanceManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Previsão e rascunhos locais; a emissão fiscal aguarda acesso à API do TOConline. */
#[Layout('layouts.management')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'aba', except: 'forecast')]
    public string $tab = 'forecast';

    public string $month = '';

    public FinancialRecordForm $form;

    public bool $showForm = false;

    #[Locked]
    public string $formMode = 'draft';

    public bool $showPreview = false;

    /** Abre a previsão do mês atual, incluindo contratos vencidos de meses anteriores. */
    public function mount(): void
    {
        $this->month = today()->format('Y-m');
    }

    /** Cada separador ou período regressa à primeira página. */
    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'month'], true)) {
            $this->resetPage();
            $this->showPreview = false;
        }
        if ($property === 'form.client_id') {
            $this->form->service_id = '';
        }
    }

    /** A validação do mês precede qualquer consulta ou preparação. */
    private function through(): CarbonImmutable
    {
        $this->validate(['month' => ['required', 'date_format:Y-m']], ['date_format' => 'Escolha um mês válido.']);

        return CarbonImmutable::createFromFormat('!Y-m', $this->month)->endOfMonth();
    }

    /** A pré-visualização não altera contratos nem cria documentos. */
    public function preview(): void
    {
        $this->through();
        $this->showPreview = true;
    }

    /** O botão confirma expressamente a criação de rascunhos, com proteção contra duplicados. */
    public function prepare(): void
    {
        abort_unless($this->showPreview, 403);
        $count = app(FinanceManager::class)->prepare($this->through(), auth()->user()?->id);
        $this->showPreview = false;
        session()->flash('finance-message', $count.' rascunho(s) preparado(s). Nenhuma fatura foi emitida.');
    }

    /** Distingue a preparação manual do registo de uma fatura já emitida externamente. */
    public function create(string $mode = 'draft'): void
    {
        abort_unless(in_array($mode, ['draft', 'invoice'], true), 404);
        $this->form->prepare();
        $this->formMode = $mode;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** Cancelar elimina apenas os valores ainda não guardados. */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    /** A responsabilidade de validação monetária pertence ao formulário partilhado. */
    public function save(): void
    {
        abort_unless($this->showForm, 403);
        if ($this->formMode === 'invoice') {
            $this->form->invoice();
        } else {
            $this->form->draft();
        }
        $this->closeForm();
        session()->flash('finance-message', 'Registo guardado com sucesso.');
    }

    /** As listagens distinguem sempre previsão sem IVA, rascunhos e faturas externas. */
    public function render(): View
    {
        abort_unless(in_array($this->tab, ['forecast', 'drafts', 'documents', 'schedule'], true), 404);
        $forecast = app(FinanceManager::class)->forecast($this->through());

        return view('livewire.billing.index', [
            'forecastTotal' => (int) (clone $forecast)->sum('price_cents'),
            'forecastCount' => (clone $forecast)->count(),
            'services' => $this->tab === 'forecast' ? $forecast->orderBy('next_billing_on')->orderBy('id')->paginate(15) : null,
            'drafts' => $this->tab === 'drafts' ? BillingDraft::with('client')->latest('id')->paginate(15) : null,
            'invoices' => $this->tab === 'documents' ? Invoice::with('client')->latest('issued_on')->latest('id')->paginate(15) : null,
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'formServices' => $this->showForm ? ContractedService::where('client_id', $this->form->client_id)->orderBy('name')->get(['id', 'name']) : collect(),
            'settings' => ManagementSetting::find(1),
        ])->title('Faturação');
    }
}
