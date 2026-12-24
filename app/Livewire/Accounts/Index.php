<?php

namespace App\Livewire\Accounts;

use App\Livewire\Forms\FinancialRecordForm;
use App\Models\Client;
use App\Models\DebitItem;
use App\Models\Invoice;
use App\Models\Receipt;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Consulta saldos e recebimentos com base em faturas externas efetivamente registadas. */
#[Layout('layouts.management')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'cliente', except: '')]
    public string $clientFilter = '';

    public FinancialRecordForm $form;

    public bool $showForm = false;

    /** As ligações da ficha abrem o formulário com o titular selecionado. */
    public function mount(): void
    {
        if (request()->boolean('novo')) {
            $this->create();
        }
    }

    /** Alterar o titular limpa a seleção anterior para evitar uma fatura de outro cliente. */
    public function updated(string $property): void
    {
        if ($property === 'clientFilter') {
            $this->resetPage();
            $this->resetPage('receiptsPage');
        }
        if ($property === 'form.client_id') {
            $this->form->invoice_id = '';
        }
    }

    /** Inicializa uma referência própria que impede recibos duplicados por duplo clique. */
    public function create(): void
    {
        $this->form->prepare($this->clientFilter);
        $this->resetValidation();
        $this->showForm = true;
    }

    /** Descarta o recebimento que ainda não foi confirmado. */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    /** A liquidação é feita sob bloqueio da fatura no serviço financeiro. */
    public function save(): void
    {
        abort_unless($this->showForm, 403);
        $this->form->receipt();
        $this->closeForm();
        session()->flash('finance-message', 'Recebimento registado com sucesso.');
    }

    /** Os totais e as tabelas aplicam o mesmo filtro de titular. */
    public function render(): View
    {
        abort_unless($this->clientFilter === '' || (ctype_digit($this->clientFilter) && Client::whereKey($this->clientFilter)->exists()), 404);
        $invoices = Invoice::with('client')->when($this->clientFilter !== '', fn ($q) => $q->where('client_id', $this->clientFilter));
        $receipts = Receipt::with('invoice.client')->whereHas('invoice', fn ($q) => $q->when($this->clientFilter !== '', fn ($q) => $q->where('client_id', $this->clientFilter)));

        return view('livewire.accounts.index', [
            'balance' => (int) (clone $invoices)->selectRaw('COALESCE(SUM(total_cents - paid_cents), 0) as balance')->value('balance'),
            'paid' => (int) (clone $receipts)->sum('amount_cents'),
            'pending' => (int) DebitItem::where('status', 'pending')->whereHas('invoice', fn ($q) => $q->when($this->clientFilter !== '', fn ($q) => $q->where('client_id', $this->clientFilter)))->sum('amount_cents'),
            'invoices' => $invoices->orderByDesc('issued_on')->orderByDesc('id')->paginate(15),
            'receipts' => $receipts->orderByDesc('received_on')->orderByDesc('id')->paginate(15, ['*'], 'receiptsPage'),
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'openInvoices' => $this->showForm ? Invoice::where('client_id', $this->form->client_id)->whereColumn('paid_cents', '<', 'total_cents')->orderBy('issued_on')->get() : collect(),
        ])->title('Conta corrente');
    }
}
