<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Produz sites de teste sem contactar as URLs nem criar contratos implícitos.
 *
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    /** O servidor e o serviço são opcionais, tal como no formulário da aplicação. */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'url' => 'https://'.fake()->unique()->bothify('site-????-####.example.test'),
            'domain' => null,
            'status' => 'active',
        ];
    }
}
