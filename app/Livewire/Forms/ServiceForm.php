<?php

namespace App\Livewire\Forms;

use App\Models\Client;
use App\Models\ContractedService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Formulário partilhado: valida os contratos e mantém a mesma regra em criação e edição. */
class ServiceForm extends Form
{
    /** O ID da edição não pode ser alterado pelo navegador. */
    #[Locked]
    public ?int $serviceId = null;

    public int|string $client_id = '';

    public string $name = '';

    public string $type = 'domain';

    public string $periodicity = 'yearly';

    public string $price = '';

    public string $vat_rate = '23';

    public string $next_billing_on = '';

    public string $starts_on = '';

    public string $ends_on = '';

    public string $renewal_on = '';

    public string $billing_mode = 'automatic';

    public string $payment_method = 'transfer';

    public string $hours_mode = 'pack';

    public string $included_hours = '';

    public string $status = 'active';

    public string $notes = '';

    /** A data inicial de faturação fica editável e é sempre calculada no servidor. */
    public function prepare(?Client $client = null): void
    {
        $this->reset();
        $this->next_billing_on = today()->format('Y-m-d');

        if ($client && $client->status === 'active') {
            $this->client_id = $client->id;
            $this->payment_method = $client->payment_method === 'direct_debit' ? 'direct_debit' : 'transfer';
        }
    }

    /** Carrega os campos do contrato e apresenta as datas no formato esperado pelos campos HTML. */
    public function loadService(ContractedService $service): void
    {
        $this->reset();
        $this->serviceId = $service->id;

        foreach (['client_id', 'name', 'type', 'periodicity', 'vat_rate', 'billing_mode', 'payment_method', 'status'] as $field) {
            $this->{$field} = $service->{$field};
        }

        // Os campos HTML recebem datas sem horas, a partir das datas imutáveis do modelo.
        $this->next_billing_on = $service->next_billing_on?->format('Y-m-d') ?? '';
        $this->starts_on = $service->starts_on?->format('Y-m-d') ?? '';
        $this->ends_on = $service->ends_on?->format('Y-m-d') ?? '';
        $this->renewal_on = $service->renewal_on?->format('Y-m-d') ?? '';

        $this->price = $service->priceForForm();
        $this->hours_mode = $service->hours_mode ?? 'pack';
        $this->included_hours = $service->included_hours ?? '';
        $this->notes = $service->notes ?? '';
    }

    /** Sugere o intervalo habitual quando o utilizador escolhe outro tipo de serviço. */
    public function updatedType(): void
    {
        $this->periodicity = match ($this->type) {
            'domain' => 'yearly',
            'project' => 'once',
            default => 'monthly',
        };
    }

    /**
     * Novos contratos exigem cliente ativo; na edição mantém-se o titular original.
     * Evita que uma alteração ao formulário transfira o histórico para outro cliente.
     *
     * @return array<string, list<string|In|Exists>>
     */
    protected function rules(): array
    {
        $clientRule = Rule::exists('clients', 'id');

        if ($this->serviceId === null) {
            $clientRule->where('status', 'active');
        } else {
            $clientRule->where('id', ContractedService::findOrFail($this->serviceId)->client_id);
        }

        $rules = [
            'client_id' => ['required', 'integer', $clientRule],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(ContractedService::TYPES))],
            'periodicity' => ['required', Rule::in(array_keys(ContractedService::PERIODICITIES))],
            'price' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'vat_rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'next_billing_on' => ['nullable', 'required_if:status,active', 'date_format:Y-m-d'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d'],
            'renewal_on' => ['nullable', 'date_format:Y-m-d'],
            'billing_mode' => ['required', Rule::in(array_keys(ContractedService::BILLING_MODES))],
            'payment_method' => ['required', Rule::in(array_keys(ContractedService::PAYMENT_METHODS))],
            'hours_mode' => ['exclude_unless:type,hours', 'required', Rule::in(array_keys(ContractedService::HOURS_MODES))],
            'included_hours' => ['exclude_unless:type,hours', 'exclude_unless:hours_mode,pack', 'required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'status' => ['required', Rule::in(array_keys(ContractedService::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];

        if ($this->starts_on !== '') {
            foreach (['next_billing_on', 'ends_on', 'renewal_on'] as $field) {
                $rules[$field][] = 'after_or_equal:starts_on';
            }
        }

        if ($this->ends_on !== '') {
            $rules['next_billing_on'][] = 'before_or_equal:ends_on';
        }

        return $rules;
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
            'required_if' => 'Indique a próxima data de faturação de um serviço ativo.',
            'client_id.exists' => 'Selecione um cliente ativo. Na edição, mantenha o cliente original.',
            'integer' => 'Selecione uma opção válida para :attribute.',
            'string' => 'Preencha o campo :attribute com texto.',
            'name.max' => 'A designação não pode exceder 255 caracteres.',
            'notes.max' => 'As notas não podem exceder 5000 caracteres.',
            'price.regex' => 'Introduza um valor entre 0 e 999 999 999,99 €, com até duas casas decimais.',
            'numeric' => 'Introduza um número válido no campo :attribute.',
            'decimal' => 'Use no máximo duas casas decimais no campo :attribute.',
            'vat_rate.between' => 'A taxa de IVA deve estar entre 0 e 100%.',
            'included_hours.gt' => 'Indique um número de horas superior a zero.',
            'included_hours.max' => 'O pacote não pode exceder 100 000 horas.',
            'in' => 'Selecione uma opção válida para :attribute.',
            'date_format' => 'Introduza uma data válida no campo :attribute.',
            'after_or_equal' => 'A data de :attribute não pode ser anterior ao início do contrato.',
            'before_or_equal' => 'A próxima faturação não pode ser posterior ao fim do contrato.',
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
            'client_id' => 'cliente', 'name' => 'designação', 'type' => 'tipo de serviço',
            'periodicity' => 'periodicidade', 'price' => 'valor', 'vat_rate' => 'IVA',
            'next_billing_on' => 'próxima faturação', 'starts_on' => 'início', 'ends_on' => 'fim',
            'renewal_on' => 'renovação', 'billing_mode' => 'faturação', 'payment_method' => 'pagamento',
            'hours_mode' => 'modalidade de horas', 'included_hours' => 'horas do pacote',
            'status' => 'estado', 'notes' => 'notas',
        ];
    }

    /** Normaliza e valida antes de converter o preço em cêntimos, sem arredondar valores inválidos. */
    public function store(): ContractedService
    {
        $this->name = trim($this->name);
        $this->notes = trim($this->notes);
        $this->price = str_replace(',', '.', trim($this->price));
        $this->vat_rate = str_replace(',', '.', trim($this->vat_rate));
        $this->included_hours = str_replace(',', '.', trim($this->included_hours));
        $data = $this->validate();
        [$euros, $cents] = array_pad(explode('.', $data['price']), 2, '0');
        $data['price_cents'] = ((int) $euros * 100) + (int) str_pad($cents, 2, '0');
        unset($data['price']);

        foreach (['next_billing_on', 'starts_on', 'ends_on', 'renewal_on', 'notes'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }

        // Limpa os dados condicionais ao trocar de tipo ou de modalidade de horas.
        $data['hours_mode'] = $this->type === 'hours' ? $this->hours_mode : null;
        $data['included_hours'] = $this->type === 'hours' && $this->hours_mode === 'pack' ? $this->included_hours : null;

        $service = $this->serviceId ? ContractedService::findOrFail($this->serviceId) : new ContractedService;
        $service->fill($data)->save();

        return $service;
    }
}
