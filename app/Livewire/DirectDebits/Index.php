<?php

namespace App\Livewire\DirectDebits;

use App\Livewire\Forms\MandateForm;
use App\Models\Client;
use App\Models\DebitBatch;
use App\Models\DebitMandate;
use App\Models\ManagementSetting;
use App\Services\FinanceManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Mandatos, preparação de lotes e confirmação explícita de resultados bancários. */
#[Layout('layouts.management')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'cliente', except: '')]
    public string $clientFilter = '';

    public MandateForm $form;

    public bool $showForm = false;

    public bool $showPreview = false;

    public string $collectionOn = '';

    #[Locked]
    public ?int $batchId = null;

    public string $results = '';

    /** A data inicial usa o dia de preparação configurado, sem enviar cobranças ao banco. */
    public function mount(): void
    {
        $setting = ManagementSetting::query()->find(1);
        $day = $setting ? $setting->preparation_day : 1;
        $date = CarbonImmutable::today()->startOfMonth()->addDays($day - 1);
        $this->collectionOn = ($date->isPast() ? $date->addMonth() : $date)->toDateString();
    }

    /** Só consulta cobranças para uma data válida. */
    private function date(): CarbonImmutable
    {
        $this->validate(['collectionOn' => ['required', 'date_format:Y-m-d']], ['date_format' => 'Escolha uma data válida.']);

        return CarbonImmutable::parse($this->collectionOn);
    }

    /** A pré-visualização permite rever os valores antes de reservar as faturas. */
    public function preview(): void
    {
        $this->date();
        $this->showPreview = true;
    }

    /** Cria um lote interno, sem ficheiro SEPA e sem liquidação automática. */
    public function prepare(): void
    {
        abort_unless($this->showPreview, 403);
        $this->validate(['collectionOn' => ['after_or_equal:today']], ['after_or_equal' => 'Escolha hoje ou uma data futura.']);
        $batch = app(FinanceManager::class)->prepareBatch($this->date(), auth()->user()?->id);
        $this->showPreview = false;
        $this->openBatch($batch->id);
        session()->flash('finance-message', 'Lote preparado internamente. Nenhuma cobrança foi enviada ao banco.');
    }

    /** Abre resultados apenas para um lote que existe e bloqueia o identificador no navegador. */
    public function openBatch(int $id): void
    {
        DebitBatch::findOrFail($id);
        $this->batchId = $id;
        $this->results = '';
        $this->resetValidation();
    }

    /** Fecha a consulta através de uma ação do servidor, mantendo o identificador protegido. */
    public function closeBatch(): void
    {
        $this->batchId = null;
        $this->results = '';
        $this->resetValidation();
    }

    /** O formato interno deve ser preenchido apenas após confirmar o resultado junto do banco. */
    public function importResults(): void
    {
        abort_if($this->batchId === null, 403);
        $this->validate(['results' => ['required', 'string', 'max:50000']], ['required' => 'Introduza os resultados confirmados pelo banco.']);
        app(FinanceManager::class)->reconcile($this->batchId, $this->results, auth()->user()?->id);
        $this->results = '';
        session()->flash('finance-message', 'Resultados confirmados. Apenas as cobranças pagas geraram recebimentos.');
    }

    /** A libertação de saldos é permitida apenas antes de qualquer resultado confirmado. */
    public function cancelBatch(): void
    {
        abort_if($this->batchId === null, 403);
        app(FinanceManager::class)->cancelBatch($this->batchId);
        session()->flash('finance-message', 'Lote cancelado. As faturas continuam por liquidar.');
    }

    /** O formulário de edição não expõe o IBAN já guardado. */
    public function editMandate(int $id): void
    {
        $this->form->loadMandate(DebitMandate::findOrFail($id));
        $this->showForm = true;
        $this->resetValidation();
    }

    /** A ficha do cliente pode preencher o titular de uma nova autorização. */
    public function create(): void
    {
        $this->form->reset();
        $this->form->client_id = $this->clientFilter;
        $client = Client::query()->whereKey($this->clientFilter)->first();
        $this->form->holder = $client ? $client->name : '';
        $this->showForm = true;
        $this->resetValidation();
    }

    /** Fecha o diálogo e descarta dados sensíveis ainda não guardados. */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    /** Só aceita submissões de um formulário aberto. */
    public function save(): void
    {
        abort_unless($this->showForm, 403);
        $this->form->store();
        $this->closeForm();
        session()->flash('finance-message', 'Autorização guardada com sucesso.');
    }

    /** As cobranças são globais; o filtro de cliente aplica-se à consulta dos mandatos. */
    public function render(): View
    {
        abort_unless($this->clientFilter === '' || (ctype_digit($this->clientFilter) && Client::whereKey($this->clientFilter)->exists()), 404);
        $eligible = app(FinanceManager::class)->eligible($this->date());

        return view('livewire.direct-debits.index', [
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'mandates' => DebitMandate::with('client')->when($this->clientFilter !== '', fn ($q) => $q->where('client_id', $this->clientFilter))->orderByDesc('id')->paginate(15, ['*'], 'mandatesPage'),
            'eligibleTotal' => (int) (clone $eligible)->selectRaw('COALESCE(SUM(total_cents - paid_cents), 0) as balance')->value('balance'),
            'eligible' => $eligible->orderBy('id')->paginate(15),
            'batches' => DebitBatch::withSum('items', 'amount_cents')->latest('id')->paginate(10, ['*'], 'batchesPage'),
            'batch' => $this->batchId ? DebitBatch::with('items.invoice.client', 'items.mandate')->findOrFail($this->batchId) : null,
        ])->title('Débitos diretos');
    }
}
