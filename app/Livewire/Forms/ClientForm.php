<?php

namespace App\Livewire\Forms;

use App\Models\Client;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Centraliza a edição e validação para que criar e editar a ficha sigam as mesmas regras. */
class ClientForm extends Form
{
    /** O navegador não pode trocar a chave do registo que está a ser editado. */
    #[Locked]
    public ?int $clientId = null;

    public string $name = '';

    public string $tax_id = '';

    public string $email = '';

    public string $contact_name = '';

    public string $phone = '';

    public string $billing_address = '';

    public int|string $payment_terms_days = 30;

    public string $billing_mode = 'per_service';

    public string $payment_method = 'transfer';

    public string $status = 'active';

    /** Carrega apenas os campos editáveis; nunca expõe atributos internos do modelo. */
    public function loadClient(Client $client): void
    {
        $this->reset();
        $this->clientId = $client->id;

        foreach ($client->getFillable() as $field) {
            $this->{$field} = $client->{$field} ?? '';
        }
    }

    /**
     * Aceita identificadores fiscais internacionais; o NIF não é obrigatório nesta fase.
     * A unicidade ignora exclusivamente o cliente atual e admite várias fichas sem NIF.
     *
     * @return array<string, list<string|Unique|In>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:32', Rule::unique('clients', 'tax_id')->ignore($this->clientId)],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'billing_address' => ['nullable', 'string', 'max:2000'],
            'payment_terms_days' => ['required', 'integer', 'min:0', 'max:365'],
            'billing_mode' => ['required', Rule::in(array_keys(Client::BILLING_MODES))],
            'payment_method' => ['required', Rule::in(array_keys(Client::PAYMENT_METHODS))],
            'status' => ['required', Rule::in(array_keys(Client::STATUSES))],
        ];
    }

    /**
     * As mensagens do formulário são mantidas em português de Portugal.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'required' => 'Preencha o campo :attribute.',
            'string' => 'Preencha o campo :attribute com texto.',
            'max.string' => 'O campo :attribute não pode exceder :max caracteres.',
            'email.email' => 'Introduza um endereço de e-mail válido.',
            'tax_id.unique' => 'Já existe um cliente com este número de identificação fiscal.',
            'payment_terms_days.integer' => 'Introduza um número inteiro de dias.',
            'payment_terms_days.min' => 'O prazo de pagamento não pode ser negativo.',
            'payment_terms_days.max' => 'O prazo de pagamento não pode exceder 365 dias.',
            'in' => 'Selecione uma opção válida para :attribute.',
        ];
    }

    /**
     * Traduz os nomes técnicos usados nas mensagens de validação.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nome / denominação', 'tax_id' => 'NIF', 'email' => 'e-mail',
            'contact_name' => 'contacto', 'phone' => 'telefone', 'billing_address' => 'morada fiscal',
            'payment_terms_days' => 'prazo de pagamento', 'billing_mode' => 'faturação',
            'payment_method' => 'forma de pagamento', 'status' => 'estado',
        ];
    }

    /** Normaliza os campos antes de validar e grava exclusivamente os dados validados. */
    public function store(): Client
    {
        $this->name = trim($this->name);
        $this->tax_id = mb_strtoupper(preg_replace('/\s+/u', '', $this->tax_id) ?? '');
        $this->email = mb_strtolower(trim($this->email));
        $this->contact_name = trim($this->contact_name);
        $this->phone = trim($this->phone);
        $this->billing_address = trim($this->billing_address);
        $data = $this->validate();

        // Os campos vazios ficam a NULL, permitindo vários clientes sem identificação fiscal.
        foreach (['tax_id', 'email', 'contact_name', 'phone', 'billing_address'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }

        $client = $this->clientId ? Client::findOrFail($this->clientId) : new Client;
        $client->fill($data)->save();

        return $client;
    }
}
