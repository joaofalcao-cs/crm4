<?php

namespace App\Livewire\Forms;

use App\Models\Client;
use App\Models\Server;
use App\Rules\HostName;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Centraliza a criação e edição do inventário, sem estabelecer ligações à infraestrutura real. */
class ServerForm extends Form
{
    /** A chave de edição fica protegida contra alterações pelo navegador. */
    #[Locked]
    public ?int $serverId = null;

    /** Os seletores podem devolver NULL ao limpar uma opção previamente carregada como inteiro. */
    public int|string|null $client_id = '';

    public int|string|null $contracted_service_id = '';

    public string $hostname = '';

    public string $ip_address = '';

    public string $provider = '';

    public string $operating_system = '';

    public string $purpose = '';

    public string $status = 'active';

    public string $notes = '';

    /** Abre um formulário limpo, com o cliente pré-selecionado quando a origem é a sua ficha. */
    public function prepare(?Client $client = null): void
    {
        $this->reset();
        if ($client && $client->status === 'active') {
            $this->client_id = $client->id;
        }
    }

    /** Carrega apenas os campos editáveis e converte os opcionais vazios para os campos HTML. */
    public function loadServer(Server $server): void
    {
        $this->reset();
        $this->serverId = $server->id;
        $this->client_id = $server->client_id;
        $this->contracted_service_id = $server->contracted_service_id ?? '';

        foreach (['hostname', 'ip_address', 'provider', 'operating_system', 'purpose', 'status', 'notes'] as $field) {
            $this->{$field} = $server->{$field} ?? '';
        }
    }

    /** Trocar de cliente na criação descarta a associação anterior a um serviço. */
    public function updatedClientId(): void
    {
        $this->contracted_service_id = '';
    }

    /**
     * Mantém o titular original na edição e aceita apenas contratos do mesmo cliente.
     *
     * @return array<string, list<string|Exists|In|HostName|Unique>>
     */
    protected function rules(): array
    {
        $clientRule = Rule::exists('clients', 'id');
        if ($this->serverId === null) {
            $clientRule->where('status', 'active');
        } else {
            $clientRule->where('id', Server::findOrFail($this->serverId)->client_id);
        }

        return [
            'client_id' => ['required', 'integer', $clientRule],
            'contracted_service_id' => ['nullable', 'integer', Rule::exists('contracted_services', 'id')->where('client_id', $this->client_id)],
            'hostname' => ['bail', 'required', 'string', 'max:253', new HostName, Rule::unique('servers', 'hostname')->ignore($this->serverId)],
            'ip_address' => ['nullable', 'ip'],
            'provider' => ['nullable', 'string', 'max:255'],
            'operating_system' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Server::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * As instruções de validação são apresentadas em português de Portugal.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'required' => 'Preencha o campo :attribute.',
            'string' => 'Preencha o campo :attribute com texto.',
            'integer' => 'Selecione uma opção válida para :attribute.',
            'max.string' => 'O campo :attribute não pode exceder :max caracteres.',
            'in' => 'Selecione um estado válido.',
            'client_id.exists' => 'Selecione um cliente ativo. Na edição, mantenha o titular original.',
            'contracted_service_id.exists' => 'Selecione um serviço contratado pelo cliente desta ficha.',
            'hostname.unique' => 'Já existe um servidor com este hostname.',
            'ip_address.ip' => 'Introduza um endereço IPv4 ou IPv6 válido.',
        ];
    }

    /**
     * Traduz os nomes internos dos campos usados nas mensagens de validação.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'client_id' => 'cliente', 'contracted_service_id' => 'serviço contratado', 'status' => 'estado', 'notes' => 'notas',
            'hostname' => 'hostname', 'ip_address' => 'endereço IP', 'provider' => 'fornecedor', 'operating_system' => 'sistema operativo', 'purpose' => 'função',
        ];
    }

    /** Normaliza e valida os campos antes de gravar exclusivamente os dados aceites. */
    public function store(): Server
    {
        $this->hostname = trim($this->hostname);
        $this->ip_address = trim($this->ip_address);
        $this->provider = trim($this->provider);
        $this->operating_system = trim($this->operating_system);
        $this->purpose = trim($this->purpose);
        $this->notes = trim($this->notes);
        $this->hostname = mb_strtolower($this->hostname);
        $data = $this->validate();
        foreach (['contracted_service_id', 'ip_address', 'provider', 'operating_system', 'purpose', 'notes'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }

        $server = $this->serverId ? Server::findOrFail($this->serverId) : new Server;
        $server->fill($data)->save();

        return $server;
    }
}
