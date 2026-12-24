<?php

use App\Livewire\Clients\Index;
use App\Livewire\Clients\Show;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

// A aplicação é interna: as listagens e as fichas exigem sempre uma sessão válida.
test('guests cannot access client pages', function () {
    $client = Client::factory()->create();
    $this->get(route('clients.index'))->assertRedirect(route('login'));
    $this->get(route('clients.show', $client))->assertRedirect(route('login'));
});

// As páginas devem apresentar os dados reais e nunca depender dos exemplos das imagens.
test('authenticated users can view the list and a client file', function () {
    $client = Client::factory()->create(['name' => 'Cliente de teste']);
    $this->actingAs(User::factory()->create());

    $this->get(route('clients.index'))->assertOk()->assertSee('Cliente de teste');
    $this->get(route('clients.show', $client))->assertOk()->assertSee($client->reference());
    $this->get('/clients/999999')->assertNotFound();
});

// A gravação normaliza texto e distingue um campo opcional vazio de um NIF repetido.
test('clients can be created with normalised optional data', function () {
    $this->actingAs(User::factory()->create());
    Client::factory()->create(['tax_id' => null]);

    Livewire::test(Index::class)
        ->call('create')
        ->set('form.name', '  Nova Empresa  ')
        ->set('form.email', ' GERAL@EXEMPLO.PT ')
        ->set('form.contact_name', ' Ana Silva ')
        ->set('form.payment_terms_days', 0)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('clients.show', Client::where('name', 'Nova Empresa')->firstOrFail()));

    $this->assertDatabaseHas('clients', [
        'name' => 'Nova Empresa', 'email' => 'geral@exemplo.pt',
        'contact_name' => 'Ana Silva', 'tax_id' => null, 'payment_terms_days' => 0,
    ]);
});

// Impede dados inválidos antes de qualquer escrita, incluindo NIF normalizado já utilizado.
test('invalid client data cannot be saved', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->create());
    Client::factory()->create(['tax_id' => 'PT123456789']);

    Livewire::test(Index::class)
        ->call('create')->set('form.name', 'Cliente válido')
        ->set('form.'.$field, $value)->call('save')
        ->assertHasErrors(['form.'.$field]);

    expect(Client::count())->toBe(1);
})->with([
    'nome vazio' => ['name', '   '],
    'email inválido' => ['email', 'email-invalido'],
    'NIF repetido' => ['tax_id', ' pt 123456789 '],
    'prazo negativo' => ['payment_terms_days', -1],
    'prazo excessivo' => ['payment_terms_days', 366],
    'prazo fracionário' => ['payment_terms_days', '1.5'],
    'estado inválido' => ['status', 'deleted'],
    'faturação inválida' => ['billing_mode', 'invalid'],
    'pagamento inválido' => ['payment_method', 'invalid'],
]);

// Alterar o estado não elimina a entidade nem obriga a alterar o seu próprio NIF.
test('client details and status can be edited without deleting the client', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create(['tax_id' => '123456789']);

    Livewire::test(Show::class, ['client' => $client])
        ->call('edit')->set('form.name', 'Nome atualizado')->set('form.status', 'inactive')
        ->call('save')->assertHasNoErrors()->assertSet('showForm', false);

    expect($client->refresh()->name)->toBe('Nome atualizado');
    expect($client->status)->toBe('inactive');
    expect($client->tax_id)->toBe('123456789');
});

// Cancelar deve descartar o rascunho e uma nova abertura deve recuperar os dados da BD.
test('cancelling an edit leaves the persisted data unchanged', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create(['name' => 'Nome original']);

    Livewire::test(Show::class, ['client' => $client])
        ->call('edit')->set('form.name', 'Rascunho')
        ->call('closeForm')->call('edit')->assertSet('form.name', 'Nome original');

    expect($client->refresh()->name)->toBe('Nome original');
});

// A pesquisa aceita dados de contacto e trata caracteres especiais como texto literal.
test('search filters clients and escapes SQL wildcard characters', function () {
    $this->actingAs(User::factory()->create());
    Client::factory()->create(['name' => 'Empresa 100% PT', 'contact_name' => 'Ana Específica']);
    Client::factory()->create(['name' => 'Outra empresa', 'contact_name' => 'Outro contacto']);

    Livewire::test(Index::class)->set('search', 'Ana Específica')
        ->assertSee('Empresa 100% PT')->assertDontSee('Outra empresa');
    Livewire::test(Index::class)->set('search', '%')
        ->assertSee('Empresa 100% PT')->assertDontSee('Outra empresa');
});

// O ID bloqueado não pode ser adulterado para gravar noutro cliente.
test('the edited client identifier is locked against browser changes', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    $other = Client::factory()->create();

    Livewire::test(Show::class, ['client' => $client])
        ->call('edit')->set('form.clientId', $other->id);
})->throws(CannotUpdateLockedPropertyException::class);

// Uma ação de gravação fora do formulário aberto não pode criar clientes adicionais na ficha.
test('saving a client file requires opening its edit form', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();

    Livewire::test(Show::class, ['client' => $client])->call('save')->assertForbidden();
    expect(Client::count())->toBe(1);
});

// Pesquisar a partir de uma página posterior regressa ao início e mantém o resultado visível.
test('client pagination resets when the search changes', function () {
    $this->actingAs(User::factory()->create());
    Client::factory()->count(16)->sequence(
        fn (Sequence $sequence) => ['name' => sprintf('Cliente %02d', $sequence->index + 1)],
    )->create();

    Livewire::test(Index::class)
        ->assertSee('Página 1 de 2')->assertDontSee('Cliente 16')
        ->call('nextPage')->assertSee('Cliente 16')
        ->set('search', 'Cliente 01')->assertSet('paginators.page', 1)
        ->assertSee('Cliente 01')->assertDontSee('Cliente 16');
});
