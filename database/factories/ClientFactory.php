<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fornece clientes isolados para testes; não é executada ao instalar a aplicação.
 *
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /** Dados fictícios que respeitam os mesmos valores por omissão do formulário. */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'tax_id' => fake()->unique()->numerify('#########'),
            'email' => fake()->safeEmail(),
            'contact_name' => fake()->name(),
            'phone' => null,
            'billing_address' => fake()->address(),
            'payment_terms_days' => 30,
            'billing_mode' => 'per_service',
            'payment_method' => 'transfer',
            'status' => 'active',
        ];
    }
}
