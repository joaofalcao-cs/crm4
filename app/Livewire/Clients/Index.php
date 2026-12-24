<?php

namespace App\Livewire\Clients;

use App\Livewire\Forms\ClientForm;
use App\Models\Client;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Lista clientes reais com pesquisa no servidor e paginação, sem carregar toda a carteira. */
#[Layout('layouts.management')]
class Index extends Component
{
    use WithPagination;

    public ClientForm $form;

    #[Url(as: 'pesquisa', except: '')]
    public string $search = '';

    public bool $showForm = false;

    /** Uma nova pesquisa regressa à primeira página para não esconder resultados existentes. */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /** Cada abertura começa com um formulário limpo, incluindo os erros da tentativa anterior. */
    public function create(): void
    {
        $this->form->reset();
        $this->resetValidation();
        $this->showForm = true;
    }

    /** Fechar nunca grava alterações; a gravação tem uma ação explícita própria. */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    /** Após criar, abre a ficha persistida para permitir confirmar os dados introduzidos. */
    public function save(): void
    {
        $client = $this->form->store();
        session()->flash('client-message', 'Cliente criado com sucesso.');
        $this->redirectRoute('clients.show', ['client' => $client], navigate: true);
    }

    /** A pesquisa trata os sinais % e _ como texto, em vez de padrões de SQL. */
    public function render(): View
    {
        $term = mb_substr(trim($this->search), 0, 255);
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $clients = Client::query()
            // A contagem agregada evita carregar todos os contratos para cada linha.
            ->withCount(['services as active_services_count' => fn ($query) => $query->where('status', 'active')])
            ->when($term !== '', fn ($query) => $query->where(function ($query) use ($pattern) {
                foreach (['name', 'email', 'tax_id', 'contact_name', 'phone'] as $field) {
                    $query->orWhereRaw($field." LIKE ? ESCAPE '!'", [$pattern]);
                }
            }))
            ->orderBy('name')->orderBy('id')->paginate(15);

        return view('livewire.clients.index', ['clients' => $clients])->title('Clientes');
    }
}
