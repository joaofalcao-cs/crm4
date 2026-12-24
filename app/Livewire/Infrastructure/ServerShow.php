<?php

namespace App\Livewire\Infrastructure;

use App\Livewire\Forms\ServerForm;
use App\Models\ContractedService;
use App\Models\Server;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/** Ficha de inventário com edição protegida e associações carregadas explicitamente. */
#[Layout('layouts.management')]
class ServerShow extends Component
{
    use WithPagination;

    #[Locked]
    public Server $server;

    public ServerForm $serverForm;

    public bool $showServerForm = false;

    /** A associação da rota ao modelo devolve 404 se o registo não existir. */
    public function mount(Server $server): void
    {
        $this->server = $server;
    }

    /** Atualiza a ficha a partir da BD antes de apresentar o formulário de edição. */
    public function edit(): void
    {
        $this->server->refresh();
        $this->serverForm->loadServer($this->server);
        $this->resetValidation();
        $this->showServerForm = true;
    }

    /** Fechar descarta o rascunho e preserva os valores anteriormente guardados. */
    public function closeServerForm(): void
    {
        $this->showServerForm = false;
        $this->serverForm->reset();
        $this->resetValidation();
    }

    /** A gravação exige um formulário aberto para o mesmo registo da ficha atual. */
    public function saveServer(): void
    {
        abort_unless($this->showServerForm && $this->serverForm->serverId === $this->server->id, 403);
        $this->server = $this->serverForm->store();
        $this->closeServerForm();
        session()->flash('infrastructure-message', 'Dados do servidor atualizados com sucesso.');
    }

    /** Prepara as relações da ficha e apenas as opções pertencentes ao titular original. */
    public function render(): View
    {
        $this->server->load(['client', 'contractedService']);
        $sites = $this->server->sites()->with('client')->orderBy('url')->orderBy('id')->paginate(15, ['*'], 'sitesPage');

        return view('livewire.infrastructure.server-show', [
            'clients' => collect([$this->server->client]),
            'serverServices' => ContractedService::where('client_id', $this->server->client_id)->orderBy('name')->get(),
            'sites' => $sites,
        ])->title($this->server->hostname);
    }
}
