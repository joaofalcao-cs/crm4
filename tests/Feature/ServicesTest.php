<?php

use App\Livewire\Clients\Show as ClientShow;
use App\Livewire\Services\Index;
use App\Livewire\Services\Show;
use App\Models\Client;
use App\Models\ContractedService;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

// A sessão é obrigatória tanto na listagem como na ficha de um serviço.
test('guests cannot access service pages', function () {
    $service = ContractedService::factory()->create();
    $this->get(route('services.index'))->assertRedirect(route('login'));
    $this->get(route('services.show', $service))->assertRedirect(route('login'));
});

// As páginas apresentam contratos persistidos e um identificador inexistente devolve 404.
test('authenticated users can view service pages', function () {
    $this->actingAs(User::factory()->create());
    $service = ContractedService::factory()->create(['name' => 'Manutenção e suporte']);

    $this->get(route('services.index'))->assertOk()->assertSee('Manutenção e suporte');
    $this->get(route('services.show', $service))->assertOk()->assertSee($service->client->name);
    $this->get('/services/999999')->assertNotFound();
});

// Cada cêntimo tem de sobreviver à introdução, à persistência e à reabertura do formulário.
test('service prices round trip exactly without rounding', function (string $input, int $cents, string $reopened) {
    Http::fake();
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();

    Livewire::test(Index::class)->call('create')
        ->set('form.client_id', $client->id)->set('form.name', '  Domínio de teste  ')
        ->set('form.price', $input)->set('form.vat_rate', '23,00')->call('save')
        ->assertHasNoErrors();

    $service = ContractedService::sole();
    expect($service->price_cents)->toBe($cents);
    expect($service->priceForForm())->toBe($reopened);
    expect($service->name)->toBe('Domínio de teste');
    expect($service->vat_rate)->toBe('23.00');

    Livewire::test(Show::class, ['service' => $service])->call('edit')->assertSet('form.price', $reopened);
    Http::assertNothingSent();
})->with([
    'gratuito' => ['0', 0, '0.00'],
    'cêntimo' => ['0,01', 1, '0.01'],
    'uma casa decimal' => ['0.1', 10, '0.10'],
    'valor habitual' => ['19,99', 1999, '19.99'],
    'limite superior' => ['999999999.99', 99999999999, '999999999.99'],
]);

// As sugestões acompanham o tipo, mas a periodicidade continua configurável pelo utilizador.
test('service types suggest a suitable billing interval', function (string $type, string $periodicity) {
    $this->actingAs(User::factory()->create());

    Livewire::test(Index::class)->call('create')->set('form.type', $type)
        ->assertSet('form.periodicity', $periodicity)
        ->set('form.periodicity', 'quarterly')->assertSet('form.periodicity', 'quarterly');
})->with([
    ['domain', 'yearly'], ['retainer', 'monthly'], ['hours', 'monthly'], ['project', 'once'], ['other', 'monthly'],
]);

// Os dados inválidos são rejeitados antes de escrever qualquer contrato.
test('invalid service fields cannot be saved', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();

    Livewire::test(Index::class)->call('create')
        ->set('form.client_id', $client->id)->set('form.name', 'Serviço válido')->set('form.price', '24.00')
        ->set('form.'.$field, $value)->call('save')->assertHasErrors(['form.'.$field]);

    expect(ContractedService::count())->toBe(0);
})->with([
    'nome vazio' => ['name', '  '],
    'cliente inexistente' => ['client_id', 999999],
    'tipo inválido' => ['type', 'unknown'],
    'periodicidade inválida' => ['periodicity', 'unknown'],
    'preço negativo' => ['price', '-1'],
    'preço por preencher' => ['price', ''],
    'precisão excessiva' => ['price', '12.345'],
    'notação exponencial' => ['price', '1e3'],
    'IVA negativo' => ['vat_rate', '-1'],
    'IVA excessivo' => ['vat_rate', '101'],
    'data inválida' => ['next_billing_on', '2027-02-31'],
    'data em falta' => ['next_billing_on', ''],
    'estado inválido' => ['status', 'deleted'],
    'cobrança inválida' => ['billing_mode', 'unknown'],
    'pagamento inválido' => ['payment_method', 'mixed'],
]);

// A vigência delimita as datas de faturação e impede um fim anterior ao início.
test('billing dates must fall within the contract term', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();

    Livewire::test(Index::class)->call('create')
        ->set('form.client_id', $client->id)->set('form.name', 'Contrato com vigência')->set('form.price', '25')
        ->set('form.starts_on', '2027-01-01')->set('form.ends_on', '2027-12-31')
        ->set('form.next_billing_on', '2028-01-01')->call('save')->assertHasErrors(['form.next_billing_on'])
        ->set('form.next_billing_on', '2027-06-01')->set('form.ends_on', '2026-12-31')
        ->call('save')->assertHasErrors(['form.ends_on']);
});

// Um pacote de horas exige a quantidade contratada; mudar de tipo limpa os campos específicos.
test('hour packs require a positive quantity and clear their details when the type changes', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();

    Livewire::test(Index::class)->call('create')
        ->set('form.client_id', $client->id)->set('form.name', 'Pack de 4 horas')
        ->set('form.type', 'hours')->set('form.price', '120')
        ->set('form.included_hours', '0')->call('save')->assertHasErrors(['form.included_hours'])
        ->set('form.included_hours', '4,50')->call('save')->assertHasNoErrors();

    $service = ContractedService::sole();
    expect($service->included_hours)->toBe('4.50');
    expect($service->hours_mode)->toBe('pack');

    Livewire::test(Show::class, ['service' => $service])->call('edit')
        ->set('form.type', 'other')->call('save')->assertHasNoErrors();

    expect($service->refresh()->hours_mode)->toBeNull();
    expect($service->included_hours)->toBeNull();
});

// Na modalidade de consumo, o preço é por hora e não existe um pacote fixo associado.
test('hour consumption stores a rate without a fixed pack', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();

    Livewire::test(Index::class)->call('create')
        ->set('form.client_id', $client->id)->set('form.name', 'Horas avulsas')
        ->set('form.type', 'hours')->set('form.hours_mode', 'consumption')
        ->set('form.price', '35.50')->set('form.included_hours', 'not-used')
        ->call('save')->assertHasNoErrors();

    $service = ContractedService::sole();
    expect($service->price_cents)->toBe(3550);
    expect($service->included_hours)->toBeNull();
    expect($service->hours_mode)->toBe('consumption');
});

// Não cria contratos novos em clientes inativos, mas permite manter os já existentes.
test('inactive clients reject new contracts but retain editable existing contracts', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create(['status' => 'inactive']);

    Livewire::test(Index::class)->call('create')
        ->set('form.client_id', $client->id)->set('form.name', 'Contrato novo')->set('form.price', '25')
        ->call('save')->assertHasErrors(['form.client_id']);

    $service = ContractedService::factory()->for($client)->create();
    Livewire::test(Show::class, ['service' => $service])->call('edit')->set('form.status', 'suspended')
        ->call('save')->assertHasNoErrors();

    expect($service->refresh()->status)->toBe('suspended');
});

// A alteração do titular não pode transferir um contrato já criado para outro cliente.
test('an existing service cannot be reassigned to another client', function () {
    $this->actingAs(User::factory()->create());
    $service = ContractedService::factory()->create();
    $other = Client::factory()->create();

    Livewire::test(Show::class, ['service' => $service])->call('edit')
        ->set('form.client_id', $other->id)->call('save')->assertHasErrors(['form.client_id']);

    expect($service->refresh()->client_id)->not->toBe($other->id);
});

// A chave de edição está protegida mesmo quando o pedido Livewire é alterado à mão.
test('the edited service identifier is locked', function () {
    $this->actingAs(User::factory()->create());
    $service = ContractedService::factory()->create();

    Livewire::test(Show::class, ['service' => $service])->call('edit')->set('form.serviceId', 999999);
})->throws(CannotUpdateLockedPropertyException::class);

// Fechar o modal descarta as alterações e a tentativa de gravar sem o abrir é recusada.
test('cancelling an edit preserves the service and a closed form cannot save', function () {
    $this->actingAs(User::factory()->create());
    $service = ContractedService::factory()->create(['name' => 'Designação original']);

    Livewire::test(Show::class, ['service' => $service])->call('edit')->set('form.name', 'Rascunho')
        ->call('closeForm')->call('edit')->assertSet('form.name', 'Designação original');
    Livewire::test(Show::class, ['service' => $service])->call('save')->assertForbidden();
    Livewire::test(Index::class)->call('save')->assertForbidden();
});

// Os filtros por tipo, titular e pesquisa combinam-se sem confundir caracteres literais com SQL.
test('services can be filtered by type client and search', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create(['name' => 'Alfa Studio']);
    ContractedService::factory()->for($client)->create(['name' => 'alfa.example', 'type' => 'domain']);
    ContractedService::factory()->create(['name' => 'Suporte 100% PT', 'type' => 'retainer']);

    Livewire::test(Index::class)->set('type', 'domain')->assertSee('alfa.example')->assertDontSee('Suporte 100% PT');
    Livewire::test(Index::class)->set('clientFilter', (string) $client->id)->assertSee('alfa.example')->assertDontSee('Suporte 100% PT');
    Livewire::test(Index::class)->set('search', 'Alfa Studio')->assertSee('alfa.example')->assertDontSee('Suporte 100% PT');
    Livewire::test(Index::class)->set('search', '%')->assertSee('Suporte 100% PT')->assertDontSee('alfa.example');
    $this->get('/services?tipo=unknown')->assertNotFound();
    $this->get('/services?cliente=999999')->assertNotFound();
});

// O filtro por tipo reinicia a paginação, evitando uma segunda página sem resultados.
test('service pagination resets after changing a filter', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    ContractedService::factory()->for($client)->count(16)->sequence(
        fn (Sequence $sequence) => ['name' => sprintf('Serviço %02d', $sequence->index + 1)],
    )->create();

    Livewire::test(Index::class)->assertSee('Página 1 de 2')->assertDontSee('Serviço 16')
        ->call('nextPage')->assertSee('Serviço 16')
        ->set('type', 'retainer')->assertSet('paginators.page', 1)
        ->assertSee('Serviço 01')->assertDontSee('Serviço 16');
});

// A ficha do cliente não pode mostrar contratos de outro titular e conta apenas os ativos.
test('a client file only shows its own services', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    ContractedService::factory()->for($client)->create(['name' => 'Serviço do cliente']);
    ContractedService::factory()->for($client)->create(['name' => 'Contrato suspenso', 'status' => 'suspended']);
    ContractedService::factory()->create(['name' => 'Contrato de outro cliente']);

    $component = Livewire::test(ClientShow::class, ['client' => $client]);
    expect($component->get('client')->active_services_count)->toBe(1);
    $component->set('tab', 'services')->assertSee('Serviço do cliente')->assertSee('Contrato suspenso')->assertDontSee('Contrato de outro cliente');
});

// A base de dados protege a associação mesmo que a eliminação seja tentada fora dos formulários.
test('a client with services cannot be deleted', function () {
    $service = ContractedService::factory()->create();
    expect(fn () => $service->client->delete())->toThrow(QueryException::class);
});
