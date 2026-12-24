<?php

use App\Http\Middleware\FinancialAccess;
use App\Http\Middleware\ManagementAdministrator;
use App\Livewire\Billing\Index;
use App\Livewire\Clients\Index as ClientsIndex;
use App\Livewire\Clients\Show as ClientShow;
use App\Livewire\Dashboard;
use App\Livewire\Infrastructure\Index as InfrastructureIndex;
use App\Livewire\Infrastructure\ServerShow;
use App\Livewire\Infrastructure\SiteShow;
use App\Livewire\Management\Settings;
use App\Livewire\Services\Index as ServicesIndex;
use App\Livewire\Services\Show as ServiceShow;
use Illuminate\Support\Facades\Route;

// A entrada do site encaminha para a autenticação, em vez de apresentar a página inicial do Laravel.
Route::redirect('/', '/login')->name('home');

Route::middleware(['auth'])->group(function () {
    // O painel consulta dados reais, com o mesmo layout dos restantes menus.
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    // Os módulos financeiros seguem a autenticação interna já usada nos restantes menus.
    Route::get('billing', Index::class)->middleware(FinancialAccess::class)->name('billing.index');
    Route::get('accounts', App\Livewire\Accounts\Index::class)->middleware(FinancialAccess::class)->name('accounts.index');
    Route::get('direct-debits', App\Livewire\DirectDebits\Index::class)->middleware(FinancialAccess::class)->name('direct-debits.index');
    Route::get('management/settings', Settings::class)->middleware(ManagementAdministrator::class)->name('management.settings');

    // O módulo de clientes está reservado aos utilizadores autenticados da aplicação interna.
    Route::get('clients', ClientsIndex::class)->name('clients.index');
    Route::get('clients/{client}', ClientShow::class)->name('clients.show');

    // As rotas de serviços usam a mesma autenticação e associação de modelos do starter kit.
    Route::get('services', ServicesIndex::class)->name('services.index');
    Route::get('services/{service}', ServiceShow::class)->name('services.show');

    // O inventário partilha a autenticação dos restantes módulos da aplicação interna.
    Route::get('infrastructure', InfrastructureIndex::class)->name('infrastructure.index');
    Route::get('infrastructure/sites/{site}', SiteShow::class)->name('infrastructure.sites.show');
    Route::get('infrastructure/servers/{server}', ServerShow::class)->name('infrastructure.servers.show');
});

require __DIR__.'/settings.php';
