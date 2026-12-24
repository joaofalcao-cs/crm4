<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ContractedService;
use App\Models\Server;
use App\Models\Site;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Preenche os módulos de gestão com exemplos fictícios, sem emitir documentos ou contactar serviços externos. */
class ManagementDemoSeeder extends Seeder
{
    /** A transação evita exemplos incompletos; os registos existentes são conservados ao repetir a execução. */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Os dados de demonstração só podem ser criados em desenvolvimento ou testes.');
        }

        DB::transaction(function (): void {
            $nextMonth = CarbonImmutable::today()->startOfMonth()->addMonth();

            $alfa = $this->client('alfa', 'Alfa Studio (teste)', 'Ana Silva', 'mixed');
            $norte = $this->client('norte', 'Norte Digital (teste)', 'João Costa', 'mixed');
            $vale = $this->client('vale', 'Vale Projetos (teste)', 'Marta Santos', 'transfer');

            $alfaDomain = $this->service($alfa, 'alfa.example.test', 'domain', 'yearly', 2400, $nextMonth->addDays(14));
            $alfaSupport = $this->service($alfa, 'Manutenção e suporte', 'retainer', 'monthly', 18000, $nextMonth, [
                'payment_method' => 'direct_debit',
            ]);
            $this->service($alfa, 'Pacote de 4 horas', 'hours', 'monthly', 12000, $nextMonth, [
                'hours_mode' => 'pack',
                'included_hours' => '4.00',
            ]);
            $norteHosting = $this->service($norte, 'Servidor virtual VPS', 'other', 'monthly', 2500, $nextMonth, [
                'payment_method' => 'direct_debit',
            ]);
            $this->service($norte, 'norte.example.test', 'domain', 'yearly', 2400, $nextMonth->addMonth()->addDay(), [
                'payment_method' => 'direct_debit',
            ]);
            $valeProject = $this->service($vale, 'Desenvolvimento do portal', 'project', 'once', 60000, $nextMonth, [
                'billing_mode' => 'manual',
            ]);

            $alfaServer = $this->server($alfa, $alfaSupport, 'demo-alfa-web-01.example.test', '192.0.2.10', 'Web / Base de dados');
            $norteServer = $this->server($norte, $norteHosting, 'demo-norte-vps-01.example.test', '192.0.2.20', 'Web / Aplicações');

            $this->site($alfa, $alfaDomain, $alfaServer, 'alfa.example.test', 'active');
            $this->site($norte, $norteHosting, $norteServer, 'norte.example.test', 'active');

            // O portal mantém o seu cliente e contrato, embora esteja alojado num servidor de outro cliente.
            $this->site($vale, $valeProject, $norteServer, 'portal.vale.example.test', 'development');
        });
    }

    /** Os endereços reservados identificam os exemplos, sem usar contactos ou dados fiscais reais. */
    private function client(string $code, string $name, string $contact, string $paymentMethod): Client
    {
        return Client::firstOrCreate(['email' => "demo.{$code}@example.test"], [
            'name' => $name,
            'contact_name' => $contact,
            'payment_terms_days' => 30,
            'billing_mode' => 'per_service',
            'payment_method' => $paymentMethod,
            'status' => 'active',
        ]);
    }

    /**
     * Os preços são cêntimos inteiros e as datas são relativas ao mês da primeira execução.
     * Repetir o seeder não altera contratos entretanto editados nem avança as suas datas.
     *
     * @param  array<string, string>  $attributes
     */
    private function service(Client $client, string $name, string $type, string $periodicity, int $priceCents, CarbonImmutable $nextBillingOn, array $attributes = []): ContractedService
    {
        return $client->services()->firstOrCreate(['name' => $name], array_merge([
            'type' => $type,
            'periodicity' => $periodicity,
            'price_cents' => $priceCents,
            'vat_rate' => '23.00',
            'starts_on' => $nextBillingOn->startOfMonth()->subMonth(),
            'next_billing_on' => $nextBillingOn,
            'billing_mode' => 'automatic',
            'payment_method' => 'transfer',
            'status' => 'active',
            'notes' => 'Dados fictícios de demonstração. Este contrato não representa uma cobrança real.',
        ], $attributes));
    }

    /** Os IP pertencem ao intervalo reservado para documentação; o inventário não configura servidores reais. */
    private function server(Client $client, ContractedService $service, string $hostname, string $ip, string $purpose): Server
    {
        return $client->servers()->firstOrCreate(['hostname' => $hostname], [
            'contracted_service_id' => $service->id,
            'ip_address' => $ip,
            'provider' => 'Fornecedor fictício',
            'operating_system' => 'Ubuntu Server 24.04 LTS',
            'purpose' => $purpose,
            'status' => 'active',
            'notes' => 'Servidor de demonstração, sem infraestrutura real associada.',
        ]);
    }

    /** Liga cada site ao contrato do seu cliente e ao servidor de alojamento escolhido. */
    private function site(Client $client, ContractedService $service, Server $server, string $domain, string $status): Site
    {
        return $client->sites()->firstOrCreate(['url' => "https://{$domain}"], [
            'domain' => $domain,
            'server_id' => $server->id,
            'contracted_service_id' => $service->id,
            'status' => $status,
            'notes' => 'Site fictício para testar a listagem e a ficha do cliente.',
        ]);
    }
}
