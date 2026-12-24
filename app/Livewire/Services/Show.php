<?php

namespace App\Livewire\Services;

use App\Livewire\Forms\ServiceForm;
use App\Models\ContractedService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Ficha de um serviço: reúne as condições do contrato e permite edição sem apagar o histórico. */
#[Layout('layouts.management')]
class Show extends Component
{
    #[Locked]
    public ContractedService $service;

    public ServiceForm $form;

    public bool $showForm = false;

    /** A associação da rota ao modelo devolve 404 se o serviço não existir. */
    public function mount(ContractedService $service): void
    {
        $this->service = $service;
    }

    /** Carrega os dados persistidos e bloqueia a alteração do titular do contrato. */
    public function edit(): void
    {
        $this->service->refresh();
        $this->form->loadService($this->service);
        $this->resetValidation();
        $this->showForm = true;
    }

    /** Fechar o modal não grava o rascunho nem altera a próxima faturação. */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    /** Exige que o formulário pertença à ficha atual, mesmo num pedido Livewire adulterado. */
    public function save(): void
    {
        abort_unless($this->showForm && $this->form->serviceId === $this->service->id, 403);
        $this->service = $this->form->store();
        $this->closeForm();
        session()->flash('service-message', 'Dados do serviço atualizados com sucesso.');
    }

    /** A relação é carregada explicitamente para a ficha e para a opção de cliente do formulário. */
    public function render(): View
    {
        $this->service->load('client');

        return view('livewire.services.show', ['clients' => collect([$this->service->client])])
            ->title($this->service->name);
    }
}
