<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\DebitMandate;
use App\Models\Invoice;
use App\Services\FinanceManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Acrescenta exemplos identificados como DEMO, exclusivamente para rever os módulos financeiros em desenvolvimento. */
class FinanceDemoSeeder extends Seeder
{
    /** As faturas fictícias não são documentos fiscais; repetir não altera registos existentes. */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Os exemplos financeiros só podem ser criados em desenvolvimento ou testes.');
        }
        $this->call(ManagementDemoSeeder::class);
        DB::transaction(function (): void {
            $alfa = Client::where('email', 'demo.alfa@example.test')->firstOrFail();
            $norte = Client::where('email', 'demo.norte@example.test')->firstOrFail();
            $vale = Client::where('email', 'demo.vale@example.test')->firstOrFail();
            $this->invoice($alfa, 'DEMO/201', 'Manutenção e suporte', 22140, 'direct_debit');
            $this->invoice($norte, 'DEMO/202', 'Servidor virtual VPS', 3075, 'direct_debit');
            $this->invoice($vale, 'DEMO/203', 'Desenvolvimento do portal', 73800, 'transfer');
            $paid = $this->invoice($alfa, 'DEMO/200', 'Pacote de 4 horas', 14760, 'transfer');
            // A referência fixa torna este recebimento de demonstração repetível sem duplicar o crédito.
            if (! $paid->receipts()->where('reference', 'demo-receipt-200')->exists() && $paid->outstanding() === 14760) {
                app(FinanceManager::class)->receive($paid->id, $alfa->id, 14760, CarbonImmutable::today()->toDateString(), 'transfer', 'demo-receipt-200', null);
            }
            foreach ([$alfa, $norte] as $client) {
                DebitMandate::firstOrCreate(['reference' => 'DEMO-MD-'.$client->id], [
                    'client_id' => $client->id, 'holder' => 'DEMONSTRAÇÃO — '.$client->name,
                    'iban' => 'PT50000201231234567890154', 'signed_on' => CarbonImmutable::today()->subMonth(), 'status' => 'valid',
                ]);
            }
        });
    }

    /** Os montantes são totais com IVA; as referências DEMO distinguem os exemplos de documentos reais. */
    private function invoice(Client $client, string $reference, string $description, int $total, string $method): Invoice
    {
        return Invoice::firstOrCreate(['external_reference' => $reference], [
            'client_id' => $client->id, 'description' => 'SIMULAÇÃO — '.$description,
            'issued_on' => CarbonImmutable::today()->startOfMonth(), 'due_on' => CarbonImmutable::today()->endOfMonth(),
            'total_cents' => $total, 'payment_method' => $method,
        ]);
    }
}
