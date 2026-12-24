<?php

namespace App\Livewire\Management;

use App\Models\ManagementSetting;
use App\Models\User;
use App\Rules\Iban;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Configura a preparação local e guarda credenciais cifradas sem as devolver ao navegador. */
#[Layout('layouts.management')]
class Settings extends Component
{
    public bool $scheduleEnabled = false;

    public string $scheduleTime = '08:00';

    public string $environment = 'test';

    public string $credential = '';

    public bool $clearCredential = false;

    public string $creditorIdentifier = '';

    public string $creditorIban = '';

    public bool $clearIban = false;

    public int|string $preparationDay = 1;

    /** Carrega apenas campos não sensíveis; campos secretos vazios conservam os valores anteriores. */
    public function mount(): void
    {
        $setting = ManagementSetting::find(1);
        if ($setting) {
            $this->scheduleEnabled = $setting->schedule_enabled;
            $this->scheduleTime = $setting->schedule_time;
            $this->environment = $setting->environment;
            $this->creditorIdentifier = $setting->creditor_identifier ?? '';
            $this->preparationDay = $setting->preparation_day;
        }
    }

    /** Atualiza apenas campos validados e permite remover segredos de forma explícita. */
    public function save(): void
    {
        $this->creditorIban = strtoupper(preg_replace('/\s+/', '', $this->creditorIban) ?? '');
        $this->validate([
            'scheduleEnabled' => ['boolean'], 'scheduleTime' => ['required', 'date_format:H:i'],
            'environment' => ['required', Rule::in(['test', 'production'])],
            'credential' => ['nullable', 'string', 'max:4000'],
            'creditorIdentifier' => ['nullable', 'string', 'max:255'],
            'creditorIban' => ['nullable', new Iban],
            'preparationDay' => ['required', 'integer', 'between:1,28'],
            'clearCredential' => ['boolean'], 'clearIban' => ['boolean'],
        ], ['date_format' => 'Introduza uma hora válida.', 'between' => 'Escolha um dia entre 1 e 28.', 'required' => 'Este campo é obrigatório.']);
        // A chave fixa mantém uma única configuração, mesmo depois de uma remoção manual.
        $setting = ManagementSetting::find(1) ?? new ManagementSetting;
        $setting->id = 1;
        $setting->fill([
            'schedule_enabled' => $this->scheduleEnabled, 'schedule_time' => $this->scheduleTime,
            'environment' => $this->environment, 'creditor_identifier' => trim($this->creditorIdentifier) ?: null,
            'preparation_day' => $this->preparationDay,
        ]);
        if ($this->clearCredential || $this->credential !== '') {
            $setting->api_credential = $this->clearCredential ? null : $this->credential;
        }
        if ($this->clearIban || $this->creditorIban !== '') {
            $setting->creditor_iban = $this->clearIban ? null : $this->creditorIban;
        }
        $setting->save();
        $this->reset('credential', 'creditorIban', 'clearCredential', 'clearIban');
        session()->flash('finance-message', 'Configurações guardadas com sucesso.');
    }

    /** Impede remover o último administrador e não permite atribuição de perfis fora desta página. */
    public function assignRole(int $userId, string $role): void
    {
        abort_unless(auth()->user()?->isManagementAdministrator(), 403);
        $data = validator(['role' => $role], ['role' => [Rule::in(['administrator', 'finance', 'technical'])]])->validate();
        DB::transaction(function () use ($userId, $data): void {
            $administrators = User::where('management_role', 'administrator')->orderBy('id')->lockForUpdate()->get();
            $user = User::lockForUpdate()->findOrFail($userId);
            if ($user->isManagementAdministrator() && $data['role'] !== 'administrator' && $administrators->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Tem de existir pelo menos um administrador.']);
            }
            $user->management_role = $data['role'];
            $user->save();
        }, 3);
        session()->flash('finance-message', 'Perfil atualizado com sucesso.');
        if ($userId === auth()->id() && $role !== 'administrator') {
            $this->redirectRoute('dashboard', navigate: true);
        }
    }

    /** Os indicadores revelam apenas a existência dos segredos, nunca os respetivos valores. */
    public function render(): View
    {
        $setting = ManagementSetting::find(1);

        return view('livewire.management.settings', [
            'users' => User::orderBy('name')->get(['id', 'name', 'management_role']),
            'hasCredential' => $setting?->getRawOriginal('api_credential') !== null,
            'hasIban' => $setting?->getRawOriginal('creditor_iban') !== null,
        ])->title('Configurações');
    }
}
