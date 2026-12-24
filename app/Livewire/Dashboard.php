<?php

namespace App\Livewire;

use App\Models\Client;
use App\Models\ContractedService;
use App\Models\DebitItem;
use App\Models\Invoice;
use App\Services\FinanceManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Resume os dados reais dos módulos e disponibiliza o acesso direto à faturação. */
#[Layout('layouts.management')]
class Dashboard extends Component
{
    /** Os saldos excluem rascunhos e os débitos pendentes não contam como recebimentos. */
    public function render(): View
    {
        return view('livewire.dashboard', [
            'clientsCount' => Client::where('status', 'active')->count(),
            'servicesCount' => ContractedService::where('status', 'active')->count(),
            'canManageFinance' => auth()->user()->canManageFinance(),
            'forecast' => auth()->user()->canManageFinance() ? (int) app(FinanceManager::class)->forecast(CarbonImmutable::today()->endOfMonth())->sum('price_cents') : 0,
            'balance' => auth()->user()->canManageFinance() ? (int) Invoice::selectRaw('COALESCE(SUM(total_cents - paid_cents), 0) as balance')->value('balance') : 0,
            'pending' => auth()->user()->canManageFinance() ? (int) DebitItem::where('status', 'pending')->sum('amount_cents') : 0,
            'recentInvoices' => auth()->user()->canManageFinance() ? Invoice::with('client')->latest('issued_on')->latest('id')->limit(5)->get() : collect(),
        ])->title('Visão geral');
    }
}
