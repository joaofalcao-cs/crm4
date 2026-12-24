<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ContractedService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Produz contratos apenas para testes; a migração não carrega exemplos na base de dados real.
 *
 * @extends Factory<ContractedService>
 */
class ContractedServiceFactory extends Factory
{
    /** Condições válidas de um serviço mensal, substituíveis nos cenários de teste. */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->words(3, true),
            'type' => 'retainer',
            'periodicity' => 'monthly',
            'price_cents' => 18000,
            'vat_rate' => '23.00',
            'next_billing_on' => today()->addMonth()->startOfMonth(),
            'billing_mode' => 'automatic',
            'payment_method' => 'transfer',
            'status' => 'active',
        ];
    }
}
