<?php

namespace App\Livewire\Infrastructure;

use App\Livewire\Forms\SiteForm;
use App\Models\ContractedService;
use App\Models\Server;
use App\Models\Site;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Ficha de inventário com edição protegida e associações carregadas explicitamente. */
#[Layout('layouts.management')]
class SiteShow extends Component
{
    #[Locked]
    public Site $site;

    public SiteForm $siteForm;

    public bool $showSiteForm = false;

    /** A associação da rota ao modelo devolve 404 se o registo não existir. */
    public function mount(Site $site): void
    {
        $this->site = $site;
    }

    /** Atualiza a ficha a partir da BD antes de apresentar o formulário de edição. */
    public function edit(): void
    {
        $this->site->refresh();
        $this->siteForm->loadSite($this->site);
        $this->resetValidation();
        $this->showSiteForm = true;
    }

    /** Fechar descarta o rascunho e preserva os valores anteriormente guardados. */
    public function closeSiteForm(): void
    {
        $this->showSiteForm = false;
        $this->siteForm->reset();
        $this->resetValidation();
    }

    /** A gravação exige um formulário aberto para o mesmo registo da ficha atual. */
    public function saveSite(): void
    {
        abort_unless($this->showSiteForm && $this->siteForm->siteId === $this->site->id, 403);
        $this->site = $this->siteForm->store();
        $this->closeSiteForm();
        session()->flash('infrastructure-message', 'Dados do site atualizados com sucesso.');
    }

    /** Prepara as relações da ficha e apenas as opções pertencentes ao titular original. */
    public function render(): View
    {
        $this->site->load(['client', 'server', 'contractedService']);

        return view('livewire.infrastructure.site-show', [
            'clients' => collect([$this->site->client]),
            'servers' => Server::orderBy('hostname')->get(['id', 'hostname', 'status']),
            'siteServices' => ContractedService::where('client_id', $this->site->client_id)->orderBy('name')->get(),
        ])->title($this->site->displayUrl());
    }
}
