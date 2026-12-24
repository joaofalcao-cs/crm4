<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Restringe a faturação, a conta corrente e os débitos diretos aos perfis financeiros. */
class FinancialAccess
{
    /** A mesma verificação é repetida nos pedidos Livewire através de middleware persistente. */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canManageFinance(), 403);

        return $next($request);
    }
}
