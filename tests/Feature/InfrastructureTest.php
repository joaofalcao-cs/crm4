<?php

use App\Livewire\Clients\Show as ClientShow;
use App\Livewire\Infrastructure\Index;
use App\Livewire\Infrastructure\ServerShow;
use App\Livewire\Infrastructure\SiteShow;
use App\Models\Client;
use App\Models\ContractedService;
use App\Models\Server;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

// A aplicação interna exige autenticação nas listagens e nas duas fichas técnicas.
test('guests cannot access infrastructure pages', function () {
    $site = Site::factory()->create();
    $server = Server::factory()->create();
    foreach ([route('infrastructure.index'), route('infrastructure.sites.show', $site), route('infrastructure.servers.show', $server)] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

// As páginas apresentam dados reais e os identificadores inexistentes devolvem 404.
test('authenticated users can consult both inventory tabs and detail pages', function () {
    $this->actingAs(User::factory()->create());
    $server = Server::factory()->create(['hostname' => 'web-01.example.test']);
    $site = Site::factory()->create(['url' => 'https://portal.example.test', 'server_id' => $server->id]);
    $this->get(route('infrastructure.index'))->assertOk()->assertSee('portal.example.test');
    $this->get(route('infrastructure.index', ['aba' => 'servers']))->assertOk()->assertSee('web-01.example.test');
    $this->get(route('infrastructure.sites.show', $site))->assertOk()->assertSee('web-01.example.test');
    $this->get(route('infrastructure.servers.show', $server))->assertOk()->assertSee('portal.example.test');
    $this->get('/infrastructure/sites/999999')->assertNotFound();
    $this->get('/infrastructure/servers/999999')->assertNotFound();
});

// O inventário não faz pedidos aos endereços guardados nem cria contratos implícitos.
test('servers can be created with normalised fields and optional technical data', function () {
    Http::fake();
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    $contract = ContractedService::factory()->for($client)->create();
    Livewire::test(Index::class)->call('createServer')
        ->set('serverForm.client_id', $client->id)->set('serverForm.hostname', '  WEB-01.Example.Test  ')
        ->set('serverForm.ip_address', ' 2001:db8::1 ')->set('serverForm.provider', ' Fornecedor cloud ')
        ->set('serverForm.contracted_service_id', $contract->id)->call('saveServer')->assertHasNoErrors();

    $server = Server::sole();
    expect($server->hostname)->toBe('web-01.example.test');
    expect($server->provider)->toBe('Fornecedor cloud');
    expect($server->ip_address)->toBe('2001:db8::1');
    expect($server->operating_system)->toBeNull();
    expect($server->contracted_service_id)->toBe($contract->id);
    expect(ContractedService::count())->toBe(1);
    Http::assertNothingSent();
});

// Um site pode ser registado antes de se conhecerem o alojamento e o contrato comercial.
test('sites can be created without a server or a contracted service', function () {
    Http::fake();
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    Livewire::test(Index::class)->call('createSite')->set('siteForm.client_id', $client->id)
        ->set('siteForm.url', ' https://portal.example.test/Caminho ')->set('siteForm.domain', ' EXAMPLE.TEST ')
        ->call('saveSite')->assertHasNoErrors();
    $site = Site::sole();
    expect($site->url)->toBe('https://portal.example.test/Caminho');
    expect($site->domain)->toBe('example.test');
    expect($site->displayUrl())->toBe('portal.example.test/Caminho');
    expect($site->server_id)->toBeNull();
    expect($site->contracted_service_id)->toBeNull();
    Http::assertNothingSent();
});

// As imagens permitem alojamento partilhado: o servidor pode ter um titular diferente do site.
test('a server may host sites belonging to another client', function () {
    $this->actingAs(User::factory()->create());
    $server = Server::factory()->create();
    $client = Client::factory()->create();
    $contract = ContractedService::factory()->for($client)->create();
    Livewire::test(Index::class)->call('createSite')->set('siteForm.client_id', $client->id)
        ->set('siteForm.url', 'https://shared.example.test')->set('siteForm.server_id', $server->id)
        ->set('siteForm.contracted_service_id', $contract->id)->call('saveSite')->assertHasNoErrors();
    expect(Site::sole()->client_id)->toBe($client->id);
    expect($server->sites()->count())->toBe(1);
    expect($server->client_id)->not->toBe($client->id);
});

// Impede hostnames inválidos, opções adulteradas e endereços IP mal formados.
test('invalid server data cannot be saved', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    Server::factory()->create(['hostname' => 'duplicate.example.test']);
    Livewire::test(Index::class)->call('createServer')->set('serverForm.client_id', $client->id)
        ->set('serverForm.hostname', 'valid.example.test')->set('serverForm.'.$field, $value)
        ->call('saveServer')->assertHasErrors(['serverForm.'.$field]);
    expect(Server::count())->toBe(1);
})->with([
    'cliente por selecionar' => ['client_id', ''],
    'cliente inexistente' => ['client_id', 999999],
    'hostname vazio' => ['hostname', '   '],
    'hostname com protocolo' => ['hostname', 'https://server.example.test'],
    'hostname com espaços' => ['hostname', 'server example.test'],
    'segmento inválido' => ['hostname', '-server.example.test'],
    'segmento demasiado extenso' => ['hostname', str_repeat('a', 64).'.test'],
    'hostname repetido sem distinguir maiúsculas' => ['hostname', ' DUPLICATE.Example.Test '],
    'endereço IP inválido' => ['ip_address', '999.999.999.999'],
    'estado inválido' => ['status', 'deleted'],
    'contrato inexistente' => ['contracted_service_id', 999999],
]);

// URLs externas só são guardadas nos protocolos de navegação previstos e sem credenciais embutidas.
test('invalid site data cannot be saved', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    Livewire::test(Index::class)->call('createSite')->set('siteForm.client_id', $client->id)
        ->set('siteForm.url', 'https://valid.example.test')->set('siteForm.'.$field, $value)
        ->call('saveSite')->assertHasErrors(['siteForm.'.$field]);
    expect(Site::count())->toBe(0);
})->with([
    'cliente por selecionar' => ['client_id', ''],
    'cliente inexistente' => ['client_id', 999999],
    'URL vazia' => ['url', '   '],
    'URL sem protocolo' => ['url', 'example.test'],
    'protocolo indevido' => ['url', 'javascript:alert(1)'],
    'protocolo FTP' => ['url', 'ftp://example.test'],
    'credenciais na URL' => ['url', 'https://user:password@example.test'],
    'domínio com caminho' => ['domain', 'example.test/path'],
    'servidor inexistente' => ['server_id', 999999],
    'contrato inexistente' => ['contracted_service_id', 999999],
    'estado inválido' => ['status', 'deleted'],
]);

// A ligação a um servidor partilhado não permite selecionar um contrato de outro cliente.
test('technical records only accept contracted services of their own client', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    $otherContract = ContractedService::factory()->create();
    Livewire::test(Index::class)->call('createServer')->set('serverForm.client_id', $client->id)
        ->set('serverForm.hostname', 'own.example.test')->set('serverForm.contracted_service_id', $otherContract->id)
        ->call('saveServer')->assertHasErrors(['serverForm.contracted_service_id']);
    Livewire::test(Index::class)->call('createSite')->set('siteForm.client_id', $client->id)
        ->set('siteForm.url', 'https://own.example.test')->set('siteForm.contracted_service_id', $otherContract->id)
        ->call('saveSite')->assertHasErrors(['siteForm.contracted_service_id']);
});

// Permite manter o inventário de um cliente desativado, mas não criar novas associações nesse cliente.
test('inactive clients reject new inventory but keep existing records editable', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create(['status' => 'inactive']);
    Livewire::test(Index::class)->call('createServer')->set('serverForm.client_id', $client->id)
        ->set('serverForm.hostname', 'inactive.example.test')->call('saveServer')->assertHasErrors(['serverForm.client_id']);
    Livewire::test(Index::class)->call('createSite')->set('siteForm.client_id', $client->id)
        ->set('siteForm.url', 'https://inactive.example.test')->call('saveSite')->assertHasErrors(['siteForm.client_id']);
    $server = Server::factory()->for($client)->create();
    $site = Site::factory()->for($client)->create();
    Livewire::test(ServerShow::class, ['server' => $server])->call('edit')->set('serverForm.status', 'maintenance')
        ->call('saveServer')->assertHasNoErrors();
    Livewire::test(SiteShow::class, ['site' => $site])->call('edit')->set('siteForm.status', 'suspended')
        ->call('saveSite')->assertHasNoErrors();
    expect($server->refresh()->status)->toBe('maintenance');
    expect($site->refresh()->status)->toBe('suspended');
});

// A edição mantém o titular original mesmo quando o pedido é alterado fora do formulário.
test('existing inventory cannot be reassigned to another client', function () {
    $this->actingAs(User::factory()->create());
    $other = Client::factory()->create();
    $server = Server::factory()->create();
    $site = Site::factory()->create();
    Livewire::test(ServerShow::class, ['server' => $server])->call('edit')->set('serverForm.client_id', $other->id)
        ->call('saveServer')->assertHasErrors(['serverForm.client_id']);
    Livewire::test(SiteShow::class, ['site' => $site])->call('edit')->set('siteForm.client_id', $other->id)
        ->call('saveSite')->assertHasErrors(['siteForm.client_id']);
    expect($server->refresh()->client_id)->not->toBe($other->id);
    expect($site->refresh()->client_id)->not->toBe($other->id);
});

// O mesmo hostname pode ser mantido na edição e a associação ao alojamento pode ser removida.
test('edits persist technical details and allow clearing optional associations', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    $contract = ContractedService::factory()->for($client)->create();
    $server = Server::factory()->for($client)->create(['contracted_service_id' => $contract->id]);
    $site = Site::factory()->for($client)->create(['server_id' => $server->id, 'contracted_service_id' => $contract->id]);
    Livewire::test(ServerShow::class, ['server' => $server])->call('edit')->set('serverForm.purpose', 'Web / Base de dados')
        ->set('serverForm.contracted_service_id', '')->call('saveServer')->assertHasNoErrors();
    Livewire::test(SiteShow::class, ['site' => $site])->call('edit')->set('siteForm.server_id', '')
        ->set('siteForm.contracted_service_id', '')->set('siteForm.notes', ' Notas atualizadas ')
        ->call('saveSite')->assertHasNoErrors();
    expect($site->refresh()->server_id)->toBeNull();
    expect($site->notes)->toBe('Notas atualizadas');
    expect($server->refresh()->purpose)->toBe('Web / Base de dados');
    expect($server->contracted_service_id)->toBeNull();
    expect($site->contracted_service_id)->toBeNull();
});

// Fechar o modal descarta as alterações e uma gravação sem formulário aberto é recusada.
test('cancelling technical edits preserves stored data and closed forms cannot save', function () {
    $this->actingAs(User::factory()->create());
    $server = Server::factory()->create(['hostname' => 'original.example.test']);
    $site = Site::factory()->create(['url' => 'https://original.example.test']);
    Livewire::test(ServerShow::class, ['server' => $server])->call('edit')->set('serverForm.hostname', 'draft.example.test')
        ->call('closeServerForm')->call('edit')->assertSet('serverForm.hostname', 'original.example.test');
    Livewire::test(SiteShow::class, ['site' => $site])->call('edit')->set('siteForm.url', 'https://draft.example.test')
        ->call('closeSiteForm')->call('edit')->assertSet('siteForm.url', 'https://original.example.test');
    Livewire::test(ServerShow::class, ['server' => $server])->call('saveServer')->assertForbidden();
    Livewire::test(SiteShow::class, ['site' => $site])->call('saveSite')->assertForbidden();
    Livewire::test(Index::class)->call('saveSite')->assertForbidden();
    Livewire::test(Index::class)->call('saveServer')->assertForbidden();
});

// Os identificadores bloqueados não podem apontar a gravação para outro registo.
test('the edited server identifier is locked', function () {
    $this->actingAs(User::factory()->create());
    $server = Server::factory()->create();
    Livewire::test(ServerShow::class, ['server' => $server])->call('edit')->set('serverForm.serverId', 999999);
})->throws(CannotUpdateLockedPropertyException::class);

test('the edited site identifier is locked', function () {
    $this->actingAs(User::factory()->create());
    $site = Site::factory()->create();
    Livewire::test(SiteShow::class, ['site' => $site])->call('edit')->set('siteForm.siteId', 999999);
})->throws(CannotUpdateLockedPropertyException::class);

// A pesquisa aceita dados de cliente e IP e trata os caracteres SQL como texto literal.
test('inventory tabs support search client filters and reject invalid URL filters', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create(['name' => 'Cliente específico']);
    Site::factory()->for($client)->create(['url' => 'https://specific.example.test']);
    Site::factory()->create(['url' => 'https://other.example.test']);
    Server::factory()->for($client)->create(['hostname' => 'specific.example.test', 'ip_address' => '2001:db8::8', 'provider' => 'Cloud 100% PT']);
    Server::factory()->create(['hostname' => 'other.example.test']);
    Livewire::test(Index::class)->set('clientFilter', (string) $client->id)->assertSee('specific.example.test')->assertDontSee('other.example.test');
    Livewire::test(Index::class)->set('search', 'Cliente específico')->assertSee('specific.example.test')->assertDontSee('other.example.test');
    Livewire::test(Index::class)->set('tab', 'servers')->set('search', '2001:db8::8')->assertSee('specific.example.test')->assertDontSee('other.example.test');
    Livewire::test(Index::class)->set('tab', 'servers')->set('search', '%')->assertSee('specific.example.test')->assertDontSee('other.example.test');
    $this->get('/infrastructure?aba=invalid')->assertNotFound();
    $this->get('/infrastructure?cliente=999999')->assertNotFound();
});

// Cada ficha de cliente só apresenta os registos de que é titular, não todo o alojamento partilhado.
test('client inventory tabs only list their own records', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    $server = Server::factory()->for($client)->create(['hostname' => 'owned-server.example.test']);
    Server::factory()->create(['hostname' => 'other-server.example.test']);
    Site::factory()->for($client)->create(['url' => 'https://owned-site.example.test', 'server_id' => $server->id]);
    Site::factory()->create(['url' => 'https://other-site.example.test', 'server_id' => $server->id]);
    Livewire::test(ClientShow::class, ['client' => $client])->set('tab', 'sites')
        ->assertSee('owned-site.example.test')->assertDontSee('other-site.example.test');
    Livewire::test(ClientShow::class, ['client' => $client])->set('tab', 'servers')
        ->assertSee('owned-server.example.test')->assertDontSee('other-server.example.test');
    Livewire::test(ServerShow::class, ['server' => $server])->assertSee('owned-site.example.test')->assertSee('other-site.example.test');
});

// Uma mudança de separador reinicia a página para não esconder resultados existentes.
test('inventory pagination resets when changing tabs', function () {
    $this->actingAs(User::factory()->create());
    $client = Client::factory()->create();
    Site::factory()->for($client)->count(16)->sequence(fn (Sequence $sequence) => ['url' => sprintf('https://site-%02d.example.test', $sequence->index + 1)])->create();
    Server::factory()->for($client)->create(['hostname' => 'only-server.example.test']);
    Livewire::test(Index::class)->assertSee('Página 1 de 2')->assertDontSee('site-16.example.test')
        ->call('nextPage')->assertSee('site-16.example.test')
        ->set('tab', 'servers')->assertSet('paginators.page', 1)->assertSee('only-server.example.test');
});

// As chaves externas impedem a eliminação acidental de servidores e contratos em utilização.
test('database constraints preserve technical associations', function () {
    $client = Client::factory()->create();
    $contract = ContractedService::factory()->for($client)->create();
    $server = Server::factory()->for($client)->create(['contracted_service_id' => $contract->id]);
    Site::factory()->for($client)->create(['server_id' => $server->id, 'contracted_service_id' => $contract->id]);
    expect(fn () => $server->delete())->toThrow(QueryException::class);
    expect(fn () => $contract->delete())->toThrow(QueryException::class);
    expect(fn () => $client->delete())->toThrow(QueryException::class);
});
