<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Dados de infraestrutura fictícios e reservados aos testes.
 *
 * @extends Factory<Server>
 */
class ServerFactory extends Factory
{
    /** A criação da aplicação não executa esta fábrica nem provisiona servidores. */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'hostname' => fake()->unique()->bothify('srv-????-####.example.test'),
            'ip_address' => '192.0.2.10',
            'provider' => 'Fornecedor de teste',
            'operating_system' => 'Linux',
            'purpose' => 'Web / Aplicações',
            'status' => 'active',
        ];
    }
}
