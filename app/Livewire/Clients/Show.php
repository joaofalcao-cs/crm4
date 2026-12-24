<?php

namespace App\Livewire\Clients;

use App\Livewire\Forms\ClientForm;
use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Mostra e edita a ficha do cliente escolhido na rota; uma chave inexistente devolve 404. */
#[Layout('layouts.management')]
class Show extends Component
{
    use WithPagination;

    #[Url(as: 'aba', except: 'general')]
    public string $tab = 'general';

    #[Locked]
    public Client $client;

    public ClientForm $form;

    public bool $showForm = false;

    /** O preenchimento inicial é resolvido pelo Laravel através da associação da rota ao modelo. */
    public function mount(Client $client): void
    {
        $this->client = $client;
    }

    /** Lê novamente a BD para não abrir o formulário com dados anteriores a outra edição. */
    public function edit(): void
    {
        $this->client->refresh();
        $this->form->loadClient($this->client);
        $this->resetValidation();
        $this->showForm = true;
    }

    /** Descarta o rascunho do formulário e preserva os valores já guardados na ficha. */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    /** Só permite gravar depois de abrir a edição do cliente desta ficha. */
    public function save(): void
    {
        abort_unless($this->showForm && $this->form->clientId === $this->client->id, 403);
        $this->client = $this->form->store();
        $this->closeForm();
        session()->flash('client-message', 'Dados do cliente atualizados com sucesso.');
    }

    /** Alterar o separador não deve conservar uma página antiga da lista de serviços. */
    public function updatedTab(): void
    {
        $this->resetPage('servicesPage');
        $this->resetPage('sitesPage');
        $this->resetPage('serversPage');
        $this->resetPage('movementsPage');
        $this->resetPage('mandatesPage');
    }

    /** Cada separador consulta apenas as entidades do cliente, com paginação independente. */
    public function render(): View
    {
        abort_unless(in_array($this->tab, ['general', 'services', 'sites', 'servers', 'account', 'mandates'], true), 404);
        abort_if(in_array($this->tab, ['account', 'mandates'], true) && ! auth()->user()->canManageFinance(), 403);
        $this->client->loadCount(['services as active_services_count' => fn ($query) => $query->where('status', 'active')]);
        $services = $this->tab === 'services'
            ? $this->client->services()->orderBy('name')->orderBy('id')->paginate(15, ['*'], 'servicesPage')
            : null;

        $sites = $this->tab === 'sites'
            ? $this->client->sites()->with('server')->orderBy('url')->orderBy('id')->paginate(15, ['*'], 'sitesPage')
            : null;
        $inventoryServers = $this->tab === 'servers'
            ? $this->client->servers()->withCount('sites')->orderBy('hostname')->orderBy('id')->paginate(15, ['*'], 'serversPage')
            : null;

        // Os movimentos reúnem débitos e créditos; o saldo acumulado é calculado antes da paginação.
        $movements = null;
        if ($this->tab === 'account') {
            $debits = DB::table('invoices')->where('client_id', $this->client->id)
                ->selectRaw('id, issued_on as movement_on, external_reference as reference, description, total_cents as debit_cents, 0 as credit_cents, 0 as sort_key');
            $credits = DB::table('receipts')->join('invoices', 'invoices.id', '=', 'receipts.invoice_id')->where('invoices.client_id', $this->client->id)
                ->selectRaw("receipts.id, received_on as movement_on, invoices.external_reference as reference, 'Recebimento' as description, 0 as debit_cents, amount_cents as credit_cents, 1 as sort_key");
            $movements = DB::query()->fromSub($debits->unionAll($credits), 'movements')
                ->selectRaw('*, SUM(debit_cents - credit_cents) OVER (ORDER BY movement_on, sort_key, id ROWS UNBOUNDED PRECEDING) as balance_cents')
                ->orderBy('movement_on')->orderBy('sort_key')->orderBy('id')->paginate(15, ['*'], 'movementsPage');
        }
        $mandates = $this->tab === 'mandates' ? $this->client->mandates()->latest('id')->paginate(15, ['*'], 'mandatesPage') : null;
        $balance = auth()->user()->canManageFinance() ? (int) $this->client->invoices()->selectRaw('COALESCE(SUM(total_cents - paid_cents), 0) as balance')->value('balance') : null;

        return view('livewire.clients.show', compact('services', 'sites', 'inventoryServers', 'movements', 'mandates', 'balance'))->title($this->client->name);
    }
}
