<?php

namespace App\Livewire\Services;

use App\Livewire\Forms\ServiceForm;
use App\Models\Client;
use App\Models\ContractedService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Lista os serviços com filtros no servidor e carrega os clientes sem consultas por cada linha. */
#[Layout('layouts.management')]
class Index extends Component
{
    use WithPagination;

    public ServiceForm $form;

    #[Url(as: 'tipo', except: '')]
    public string $type = '';

    #[Url(as: 'pesquisa', except: '')]
    public string $search = '';

    #[Url(as: 'cliente', except: '')]
    public string $clientFilter = '';

    public bool $showForm = false;

    /** A ficha do cliente pode abrir diretamente o modal com o titular já selecionado. */
    public function mount(): void
    {
        if (request()->boolean('novo')) {
            $this->create();
        }
    }

    /** Qualquer alteração aos filtros regressa à primeira página de resultados. */
    public function updated(string $property): void
    {
        if (in_array($property, ['type', 'search', 'clientFilter'], true)) {
            $this->resetPage();
        }
    }

    /** Preenche o titular quando a listagem foi aberta a partir da ficha de um cliente. */
    public function create(): void
    {
        $this->form->prepare(Client::whereKey($this->clientFilter)->where('status', 'active')->first());

        if (array_key_exists($this->type, ContractedService::TYPES)) {
            $this->form->type = $this->type;
            $this->form->updatedType();
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    /** Cancelar descarta o formulário, sem criar um contrato ou iniciar cobranças. */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    /** A gravação exige um formulário aberto e encaminha para a ficha do novo serviço. */
    public function save(): void
    {
        abort_unless($this->showForm && $this->form->serviceId === null, 403);
        $service = $this->form->store();
        session()->flash('service-message', 'Serviço criado com sucesso.');
        $this->redirectRoute('services.show', ['service' => $service], navigate: true);
    }

    /** Os filtros vêm do navegador: são validados antes de serem usados nas consultas. */
    public function render(): View
    {
        abort_unless($this->type === '' || array_key_exists($this->type, ContractedService::TYPES), 404);
        abort_unless($this->clientFilter === '' || (ctype_digit($this->clientFilter) && Client::whereKey($this->clientFilter)->exists()), 404);

        $term = mb_substr(trim($this->search), 0, 255);
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $services = ContractedService::query()->with('client')
            ->when($this->type !== '', fn (Builder $query) => $query->where('type', $this->type))
            ->when($this->clientFilter !== '', fn (Builder $query) => $query->where('client_id', $this->clientFilter))
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('client', fn (Builder $client) => $client->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]))))
            ->orderBy('name')->orderBy('id')->paginate(15);

        return view('livewire.services.index', [
            'services' => $services,
            'clients' => Client::orderBy('name')->get(['id', 'name', 'status']),
        ])->title('Serviços');
    }
}
