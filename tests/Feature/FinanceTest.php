<?php

use App\Livewire\Accounts\Index as Accounts;
use App\Livewire\Billing\Index as Billing;
use App\Livewire\Clients\Show as ClientShow;
use App\Livewire\DirectDebits\Index as DirectDebits;
use App\Livewire\Management\Settings;
use App\Models\BillingDraft;
use App\Models\Client;
use App\Models\ContractedService;
use App\Models\DebitMandate;
use App\Models\Invoice;
use App\Models\ManagementSetting;
use App\Models\Receipt;
use App\Models\User;
use App\Services\FinanceManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

// Cada teste usa uma base isolada e bloqueia pedidos externos: nada é enviado ao TOConline ou ao banco.
beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00'));
    Http::preventStrayRequests();
    $this->actingAs(User::factory()->create(['management_role' => 'administrator']));
});

// Os documentos do teste representam faturas externas; não dependem de contratos ou de uma API.
function financeInvoice(Client $client, string $reference = 'FT TESTE/1', string $method = 'transfer', int $total = 12300): Invoice
{
    return Invoice::create([
        'client_id' => $client->id, 'external_reference' => $reference, 'description' => 'Serviço de teste',
        'issued_on' => '2026-12-01', 'due_on' => '2026-12-31', 'total_cents' => $total, 'payment_method' => $method,
    ]);
}

// O IBAN usado é um exemplo público de validação, guardado de forma cifrada na base isolada.
function financeMandate(Client $client, string $reference = 'MD-TESTE'): DebitMandate
{
    return DebitMandate::create([
        'client_id' => $client->id, 'reference' => $reference, 'iban' => 'PT50000201231234567890154',
        'holder' => $client->name, 'signed_on' => '2026-11-01', 'status' => 'valid',
    ]);
}

// A autorização é aplicada no servidor; esconder o menu não basta.
test('management roles protect financial routes and settings', function () {
    foreach (['billing.index', 'accounts.index', 'direct-debits.index', 'management.settings'] as $route) {
        $this->get(route($route))->assertOk();
    }
    $this->actingAs(User::factory()->create(['management_role' => 'technical']));
    foreach (['billing.index', 'accounts.index', 'direct-debits.index', 'management.settings'] as $route) {
        $this->get(route($route))->assertForbidden();
    }
    $this->get(route('dashboard'))->assertOk()->assertDontSee('Ir para faturação');
    $this->actingAs(User::factory()->create(['management_role' => 'finance']));
    $this->get(route('billing.index'))->assertOk();
    $this->get(route('management.settings'))->assertForbidden();
});

// O painel elimina os placeholders e oferece a ligação pedida para a faturação.
test('dashboard shows real totals and billing link', function () {
    $client = Client::factory()->create();
    financeInvoice($client);
    $this->get(route('dashboard'))->assertOk()->assertSee('123,00 €')->assertSee(route('billing.index'));
});

// Um contrato/data é preparado uma única vez, mesmo após repetir o comando.
test('periodic preparation is idempotent and keeps invoices and balances unchanged', function () {
    $service = ContractedService::factory()->create([
        'next_billing_on' => '2026-12-01', 'starts_on' => '2026-11-01', 'ends_on' => null,
        'status' => 'active', 'billing_mode' => 'automatic', 'type' => 'retainer', 'price_cents' => 1999, 'vat_rate' => '23.00',
    ]);
    $service->client->update(['status' => 'active']);
    $this->artisan('billing:prepare')->assertSuccessful();
    $this->artisan('billing:prepare')->assertSuccessful();
    expect(BillingDraft::count())->toBe(1);
    expect(BillingDraft::sole()->total_cents)->toBe(2459);
    expect($service->fresh()->next_billing_on->toDateString())->toBe('2026-12-01');
    expect(Invoice::count())->toBe(0);
    Http::assertNothingSent();
});

// A previsão respeita a vigência, os estados e a distinção entre pacote e consumo de horas.
test('forecast excludes ineligible contracts', function (array $changes) {
    $client = Client::factory()->create(['status' => 'active']);
    ContractedService::factory()->create(array_merge([
        'client_id' => $client->id, 'status' => 'active', 'billing_mode' => 'automatic', 'type' => 'retainer',
        'next_billing_on' => '2026-12-20', 'starts_on' => '2026-01-01', 'ends_on' => null,
    ], $changes));
    expect(app(FinanceManager::class)->prepare(CarbonImmutable::today(), null))->toBe(0);
})->with([
    [['status' => 'suspended']], [['billing_mode' => 'manual']], [['next_billing_on' => '2027-01-01']],
    [['next_billing_on' => null]], [['starts_on' => '2026-12-21']], [['ends_on' => '2026-12-19']],
    [['type' => 'hours', 'hours_mode' => 'consumption']],
]);

// Rascunhos manuais mantêm o total separado da conta corrente e aceitam valores portugueses.
test('manual draft is local and validates contract ownership', function () {
    $client = Client::factory()->create();
    $other = ContractedService::factory()->create();
    $component = Livewire::test(Billing::class)->call('create')
        ->set('form.client_id', $client->id)->set('form.description', 'Assistência')
        ->set('form.amount', '19,99')->set('form.vat', '23,00')->set('form.service_id', $other->id)->call('save')
        ->assertHasErrors('form.service_id');
    $component->set('form.service_id', '')->call('save')->assertHasNoErrors();
    expect(BillingDraft::sole()->total_cents)->toBe(2459);
    expect(Invoice::count())->toBe(0);
});

// Uma referência de documento externo só pode originar uma fatura local.
test('external invoice form prevents duplicates and invalid dates', function () {
    $client = Client::factory()->create();
    $component = Livewire::test(Billing::class)->call('create', 'invoice')
        ->set('form.client_id', $client->id)->set('form.reference', 'FT TESTE/22')
        ->set('form.description', 'Manutenção')->set('form.amount', '123,00')
        ->set('form.date', '2026-12-01')->set('form.due_on', '2026-11-30')->call('save')
        ->assertHasErrors('form.due_on');
    $component->set('form.due_on', '2026-12-31')->call('save')->assertHasNoErrors();
    expect(Invoice::sole()->total_cents)->toBe(12300);
    $component->call('create', 'invoice')->set('form.client_id', $client->id)
        ->set('form.reference', 'FT TESTE/22')->set('form.description', 'Duplicado')
        ->set('form.amount', '1')->call('save')->assertHasErrors('form.reference');
});

// Um recebimento parcial reduz apenas o saldo da fatura selecionada.
test('partial receipts reject overpayment and preserve exact cents', function () {
    $client = Client::factory()->create();
    $invoice = financeInvoice($client);
    $component = Livewire::test(Accounts::class)->call('create')->set('form.client_id', $client->id)
        ->set('form.invoice_id', $invoice->id)->set('form.amount', '23,01')->call('save')->assertHasNoErrors();
    expect($invoice->fresh()->outstanding())->toBe(9999);
    $component->call('create')->set('form.client_id', $client->id)->set('form.invoice_id', $invoice->id)
        ->set('form.amount', '100,00')->call('save')->assertHasErrors('form.amount');
    expect(Receipt::count())->toBe(1);
});

// Uma fatura de outro cliente é rejeitada antes de qualquer movimentação.
test('receipt form rejects cross client invoices and future dates', function () {
    $client = Client::factory()->create();
    $invoice = financeInvoice(Client::factory()->create());
    Livewire::test(Accounts::class)->call('create')->set('form.client_id', $client->id)
        ->set('form.invoice_id', $invoice->id)->set('form.amount', '1')->call('save')->assertHasErrors('form.invoice_id');
    Livewire::test(Accounts::class)->call('create')->set('form.client_id', $invoice->client_id)
        ->set('form.invoice_id', $invoice->id)->set('form.amount', '1')->set('form.date', '2027-01-01')
        ->call('save')->assertHasErrors('form.date');
    expect(Receipt::count())->toBe(0);
});

// Repetir uma referência de pagamento confirmada é seguro e não duplica o crédito.
test('receipt reference is idempotent and detects conflicting reuse', function () {
    $client = Client::factory()->create();
    $invoice = financeInvoice($client);
    $finance = app(FinanceManager::class);
    $finance->receive($invoice->id, $client->id, 100, '2026-12-24', 'transfer', 'unique-result', null);
    $finance->receive($invoice->id, $client->id, 100, '2026-12-24', 'transfer', 'unique-result', null);
    expect($invoice->fresh()->paid_cents)->toBe(100);
    expect(fn () => $finance->receive($invoice->id, $client->id, 200, '2026-12-24', 'transfer', 'unique-result', null))->toThrow(ValidationException::class);
});

// A preparação reserva os saldos sem os liquidar e impede novas reservas e pagamentos manuais.
test('batch reservation keeps invoices unpaid and prevents competing receipts', function () {
    $client = Client::factory()->create();
    $invoice = financeInvoice($client, method: 'direct_debit');
    financeMandate($client);
    $finance = app(FinanceManager::class);
    $batch = $finance->prepareBatch(CarbonImmutable::today(), null);
    expect($invoice->fresh()->paid_cents)->toBe(0);
    expect($batch->items()->count())->toBe(1);
    expect(fn () => $finance->prepareBatch(CarbonImmutable::today(), null))->toThrow(ValidationException::class);
    expect(fn () => $finance->receive($invoice->id, $client->id, 100, '2026-12-24', 'transfer', 'manual-test', null))->toThrow(ValidationException::class);
});

// Um mandato pendente, revogado ou ainda não assinado não autoriza cobrança.
test('debit eligibility requires valid signed mandate', function (string $status, ?string $signed) {
    $client = Client::factory()->create();
    financeInvoice($client, method: 'direct_debit');
    financeMandate($client)->update(['status' => $status, 'signed_on' => $signed]);
    expect(app(FinanceManager::class)->eligible(CarbonImmutable::today())->count())->toBe(0);
})->with([['pending', '2026-11-01'], ['revoked', '2026-11-01'], ['valid', null], ['valid', '2027-01-01']]);

// A reconciliação pode conter recusas e sucessos e deve ser repetível sem duplicar recebimentos.
test('bank results reconcile paid and failed items independently and idempotently', function () {
    $client = Client::factory()->create();
    $first = financeInvoice($client, 'FT/1', 'direct_debit');
    $second = financeInvoice($client, 'FT/2', 'direct_debit');
    financeMandate($client);
    $finance = app(FinanceManager::class);
    $batch = $finance->prepareBatch(CarbonImmutable::today(), null);
    $items = $batch->items()->orderBy('id')->get();
    $csv = $items[0]->id.";paid;2026-12-24\n".$items[1]->id.';failed;2026-12-24';
    $finance->reconcile($batch->id, $csv, null);
    $finance->reconcile($batch->id, $csv, null);
    expect($first->fresh()->paid_cents)->toBe(12300);
    expect($second->fresh()->paid_cents)->toBe(0);
    expect(Receipt::count())->toBe(1);
    expect($batch->fresh()->status)->toBe('reconciled');
});

// Uma linha inválida reverte todo o ficheiro, incluindo os recebimentos de linhas anteriores.
test('invalid bank results roll back the entire import', function () {
    $client = Client::factory()->create();
    $invoice = financeInvoice($client, method: 'direct_debit');
    financeMandate($client);
    $finance = app(FinanceManager::class);
    $batch = $finance->prepareBatch(CarbonImmutable::today(), null);
    $item = $batch->items()->sole();
    expect(fn () => $finance->reconcile($batch->id, $item->id.";paid;2026-12-24\n999999;paid;2026-12-24", null))->toThrow(ValidationException::class);
    expect($invoice->fresh()->paid_cents)->toBe(0);
    expect($item->fresh()->status)->toBe('pending');
    expect(Receipt::count())->toBe(0);
});

// Cancelar liberta o saldo mas preserva o lote para histórico.
test('cancelled batch releases reservation without creating receipts', function () {
    $client = Client::factory()->create();
    $invoice = financeInvoice($client, method: 'direct_debit');
    financeMandate($client);
    $finance = app(FinanceManager::class);
    $batch = $finance->prepareBatch(CarbonImmutable::today(), null);
    $finance->cancelBatch($batch->id);
    expect($finance->reserved($invoice))->toBeFalse();
    expect($finance->eligible(CarbonImmutable::today())->count())->toBe(1);
    expect(Receipt::count())->toBe(0);
});

// O IBAN não é devolvido ao editar nem fica em texto simples na base de dados.
test('mandates validate iban and protect persisted account details', function () {
    $client = Client::factory()->create();
    $component = Livewire::test(DirectDebits::class)->call('create')->set('form.client_id', $client->id)
        ->set('form.reference', 'MD-1')->set('form.holder', 'Titular')->set('form.status', 'valid')
        ->set('form.iban', 'PT50000201231234567890154')->call('save')->assertHasErrors('form.signed_on');
    $component->set('form.signed_on', '2026-11-01')->set('form.iban', 'PT50000201231234567890155')
        ->call('save')->assertHasErrors('form.iban');
    $component->set('form.iban', 'PT50 0002 0123 1234 5678 9015 4')->call('save')->assertHasNoErrors();
    $mandate = DebitMandate::sole();
    expect(DB::table('debit_mandates')->value('iban'))->not->toContain('PT500002');
    expect($mandate->toArray())->not->toHaveKey('iban');
    $component->call('editMandate', $mandate->id)->assertSet('form.iban', '');
    $component->set('form.status', 'revoked')->call('save')->assertHasNoErrors();
    expect($mandate->fresh()->iban)->toBe('PT50000201231234567890154');
});

// Uma autorização reservada não pode ser revogada antes do resultado ou cancelamento do lote.
test('pending batches protect their mandates from edits', function () {
    $client = Client::factory()->create();
    financeInvoice($client, method: 'direct_debit');
    $mandate = financeMandate($client);
    app(FinanceManager::class)->prepareBatch(CarbonImmutable::today(), null);
    Livewire::test(DirectDebits::class)->call('editMandate', $mandate->id)->set('form.status', 'revoked')
        ->call('save')->assertHasErrors('form.reference');
    expect($mandate->fresh()->status)->toBe('valid');
});

// A configuração cifra segredos e mantém campos vazios ao reabrir a página.
test('settings encrypt secrets and allow explicit removal', function () {
    $component = Livewire::test(Settings::class)->set('credential', 'segredo-de-teste')->set('creditorIban', 'PT50000201231234567890154')
        ->set('scheduleEnabled', true)->set('scheduleTime', '09:15')->call('save')->assertHasNoErrors()->assertSet('credential', '');
    expect(DB::table('management_settings')->value('api_credential'))->not->toBe('segredo-de-teste');
    expect(ManagementSetting::find(1)->api_credential)->toBe('segredo-de-teste');
    Livewire::test(Settings::class)->assertSet('credential', '')->assertSet('creditorIban', '');
    $component->set('clearCredential', true)->call('save')->assertHasNoErrors();
    expect(ManagementSetting::find(1)->api_credential)->toBeNull();
});

// O último administrador não pode perder o acesso às configurações.
test('last administrator cannot be demoted', function () {
    User::where('id', '<>', auth()->id())->update(['management_role' => 'technical']);
    Livewire::test(Settings::class)->call('assignRole', auth()->id(), 'technical')->assertHasErrors('role');
    expect(auth()->user()->fresh()->isManagementAdministrator())->toBeTrue();
});

// A ficha integra movimentos do titular sem revelar documentos de outros clientes.
test('client account and mandate tabs stay scoped to their client', function () {
    $client = Client::factory()->create();
    $invoice = financeInvoice($client, 'FT CLIENTE/1');
    financeInvoice(Client::factory()->create(), 'FT OUTRO/2');
    app(FinanceManager::class)->receive($invoice->id, $client->id, 2300, '2026-12-24', 'transfer', 'receipt-for-client', null);
    financeMandate($client);
    Livewire::test(ClientShow::class, ['client' => $client])->set('tab', 'account')
        ->assertSee('FT CLIENTE/1')->assertSee('100,00 €')->assertDontSee('FT OUTRO/2');
    Livewire::test(ClientShow::class, ['client' => $client])->set('tab', 'mandates')->assertSee('MD-TESTE')->assertDontSee('PT50000201231234567890154');
    $this->actingAs(User::factory()->create(['management_role' => 'technical']));
    $this->get(route('clients.show', ['client' => $client, 'aba' => 'account']))->assertForbidden();
});

// A conclusão de um lote permite revogar o mandato, mas nunca reescrever a identidade usada no histórico.
test('closed batches preserve mandate identity while allowing revocation', function () {
    $client = Client::factory()->create();
    financeInvoice($client, method: 'direct_debit');
    $mandate = financeMandate($client);
    $finance = app(FinanceManager::class);
    $batch = $finance->prepareBatch(CarbonImmutable::today(), null);
    $finance->reconcile($batch->id, $batch->items()->sole()->id.';failed;2026-12-24', null);
    $component = Livewire::test(DirectDebits::class)->call('editMandate', $mandate->id)
        ->set('form.reference', 'NOVA-REFERENCIA')->call('save')->assertHasErrors('form.reference');
    $component->set('form.reference', $mandate->reference)->set('form.status', 'revoked')->call('save')->assertHasNoErrors();
    expect($mandate->fresh()->status)->toBe('revoked');
});

// Uma segunda reconciliação não pode contradizer um resultado já confirmado.
test('bank results reject contradictory confirmations', function () {
    $client = Client::factory()->create();
    financeInvoice($client, method: 'direct_debit');
    financeMandate($client);
    $finance = app(FinanceManager::class);
    $batch = $finance->prepareBatch(CarbonImmutable::today(), null);
    $id = $batch->items()->sole()->id;
    $finance->reconcile($batch->id, $id.';failed;2026-12-24', null);
    expect(fn () => $finance->reconcile($batch->id, $id.';paid;2026-12-24', null))->toThrow(ValidationException::class);
    expect(Receipt::count())->toBe(0);
});
