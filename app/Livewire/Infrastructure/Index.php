<?php

namespace App\Livewire\Infrastructure;

use App\Livewire\Forms\ServerForm;
use App\Livewire\Forms\SiteForm;
use App\Models\Client;
use App\Models\ContractedService;
use App\Models\Server;
use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Inventário técnico com dois separadores, filtros no servidor e formulários Flux independentes. */
#[Layout('layouts.management')]
class Index extends Component
{
    use WithPagination;

    public ServerForm $serverForm;

    public SiteForm $siteForm;

    #[Url(as: 'aba', except: 'sites')]
    public string $tab = 'sites';

    #[Url(as: 'pesquisa', except: '')]
    public string $search = '';

    #[Url(as: 'cliente', except: '')]
    public string $clientFilter = '';

    public bool $showSiteForm = false;

    public bool $showServerForm = false;

    /** Os atalhos da ficha do cliente abrem diretamente o formulário do separador escolhido. */
    public function mount(): void
    {
        if (request()->boolean('novo')) {
            if ($this->tab === 'servers') {
                $this->createServer();
            } else {
                $this->createSite();
            }
        }
    }

    /** Uma mudança de separador ou filtro regressa à primeira página de resultados. */
    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'search', 'clientFilter'], true)) {
            $this->resetPage();
        }
    }

    /** Cria um site sem obrigar a escolher imediatamente um servidor ou um contrato. */
    public function createSite(): void
    {
        $this->closeServerForm();
        $this->siteForm->prepare($this->selectedClient());
        $this->showSiteForm = true;
    }

    /** Cria um servidor do cliente selecionado, com estado ativo por omissão. */
    public function createServer(): void
    {
        $this->closeSiteForm();
        $this->serverForm->prepare($this->selectedClient());
        $this->showServerForm = true;
    }

    /** Cancela o rascunho do site sem escrever na base de dados. */
    public function closeSiteForm(): void
    {
        $this->showSiteForm = false;
        $this->siteForm->reset();
        $this->resetValidation();
    }

    /** Cancela o rascunho do servidor sem alterar qualquer máquina real. */
    public function closeServerForm(): void
    {
        $this->showServerForm = false;
        $this->serverForm->reset();
        $this->resetValidation();
    }

    /** Valida a criação e encaminha para a ficha do site efetivamente persistido. */
    public function saveSite(): void
    {
        abort_unless($this->showSiteForm && $this->siteForm->siteId === null, 403);
        $site = $this->siteForm->store();
        session()->flash('infrastructure-message', 'Site criado com sucesso.');
        $this->redirectRoute('infrastructure.sites.show', ['site' => $site], navigate: true);
    }

    /** Valida a criação e encaminha para a ficha do servidor efetivamente persistido. */
    public function saveServer(): void
    {
        abort_unless($this->showServerForm && $this->serverForm->serverId === null, 403);
        $server = $this->serverForm->store();
        session()->flash('infrastructure-message', 'Servidor criado com sucesso.');
        $this->redirectRoute('infrastructure.servers.show', ['server' => $server], navigate: true);
    }

    /** Só pré-seleciona clientes ativos; os restantes continuam disponíveis para consulta. */
    private function selectedClient(): ?Client
    {
        return Client::whereKey($this->clientFilter)->where('status', 'active')->first();
    }

    /** Carrega apenas a tabela do separador atual, com as relações necessárias já incluídas. */
    public function render(): View
    {
        abort_unless(in_array($this->tab, ['sites', 'servers'], true), 404);
        abort_unless($this->clientFilter === '' || (ctype_digit($this->clientFilter) && Client::whereKey($this->clientFilter)->exists()), 404);
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr(trim($this->search), 0, 255)).'%';

        if ($this->tab === 'sites') {
            $query = Site::query()->with(['client', 'server']);
            $columns = ['url', 'domain'];
        } else {
            $query = Server::query()->with('client')->withCount('sites');
            $columns = ['hostname', 'ip_address', 'provider', 'purpose'];
        }

        $records = $query
            ->when($this->clientFilter !== '', fn (Builder $query) => $query->where('client_id', $this->clientFilter))
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($pattern, $columns) {
                foreach ($columns as $column) {
                    $query->orWhereRaw($column." LIKE ? ESCAPE '!'", [$pattern]);
                }
                $query->orWhereHas('client', fn (Builder $client) => $client->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]));
            }))
            ->orderBy($this->tab === 'sites' ? 'url' : 'hostname')->orderBy('id')->paginate(15);

        return view('livewire.infrastructure.index', [
            'records' => $records,
            'clients' => Client::orderBy('name')->get(['id', 'name', 'status']),
            // A lista global é intencional: um servidor pode alojar sites de vários clientes.
            'servers' => $this->showSiteForm ? Server::orderBy('hostname')->get(['id', 'hostname', 'status']) : collect(),
            'siteServices' => $this->showSiteForm ? ContractedService::where('client_id', $this->siteForm->client_id)->orderBy('name')->get() : collect(),
            'serverServices' => $this->showServerForm ? ContractedService::where('client_id', $this->serverForm->client_id)->orderBy('name')->get() : collect(),
        ])->title('Sites e servidores');
    }
}
