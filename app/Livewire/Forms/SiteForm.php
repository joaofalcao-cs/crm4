<?php

namespace App\Livewire\Forms;

use App\Models\Client;
use App\Models\Site;
use App\Rules\HostName;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Centraliza a criação e edição do inventário, sem estabelecer ligações à infraestrutura real. */
class SiteForm extends Form
{
    /** A chave de edição fica protegida contra alterações pelo navegador. */
    #[Locked]
    public ?int $siteId = null;

    /** Os seletores podem devolver NULL ao limpar uma opção previamente carregada como inteiro. */
    public int|string|null $client_id = '';

    public int|string|null $contracted_service_id = '';

    public int|string|null $server_id = '';

    public string $url = '';

    public string $domain = '';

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
    public function loadSite(Site $site): void
    {
        $this->reset();
        $this->siteId = $site->id;
        $this->client_id = $site->client_id;
        $this->contracted_service_id = $site->contracted_service_id ?? '';
        $this->server_id = $site->server_id ?? '';

        foreach (['url', 'domain', 'status', 'notes'] as $field) {
            $this->{$field} = $site->{$field} ?? '';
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
     * @return array<string, list<string|Exists|In|HostName|Closure>>
     */
    protected function rules(): array
    {
        $clientRule = Rule::exists('clients', 'id');
        if ($this->siteId === null) {
            $clientRule->where('status', 'active');
        } else {
            $clientRule->where('id', Site::findOrFail($this->siteId)->client_id);
        }

        return [
            'client_id' => ['required', 'integer', $clientRule],
            'contracted_service_id' => ['nullable', 'integer', Rule::exists('contracted_services', 'id')->where('client_id', $this->client_id)],
            'server_id' => ['nullable', 'integer', Rule::exists('servers', 'id')],
            'url' => ['bail', 'required', 'string', 'max:2048', 'url:http,https', function (string $attribute, mixed $value, Closure $fail): void {
                // A URL é para navegação; não deve guardar credenciais embutidas no endereço.
                if (! is_string($value)) {
                    return;
                }
                $parts = parse_url($value);
                if (is_array($parts) && (isset($parts['user']) || isset($parts['pass']))) {
                    $fail('Introduza uma URL sem nome de utilizador nem palavra-passe.');
                }
            }],
            'domain' => ['nullable', 'string', 'max:253', new HostName],
            'status' => ['required', Rule::in(array_keys(Site::STATUSES))],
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
            'url.url' => 'Introduza uma URL completa que comece por http:// ou https://.',
            'server_id.exists' => 'Selecione um servidor existente.',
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
            'url' => 'URL', 'domain' => 'domínio associado', 'server_id' => 'servidor',
        ];
    }

    /** Normaliza e valida os campos antes de gravar exclusivamente os dados aceites. */
    public function store(): Site
    {
        $this->url = trim($this->url);
        $this->domain = trim($this->domain);
        $this->notes = trim($this->notes);
        $this->domain = mb_strtolower($this->domain);
        $data = $this->validate();
        foreach (['server_id', 'contracted_service_id', 'domain', 'notes'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }

        $site = $this->siteId ? Site::findOrFail($this->siteId) : new Site;
        $site->fill($data)->save();

        return $site;
    }
}
