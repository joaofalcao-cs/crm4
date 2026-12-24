<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Reserva integrações, agendamento e atribuição de perfis aos administradores. */
class ManagementAdministrator
{
    /** O perfil é consultado novamente em cada pedido autenticado. */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isManagementAdministrator(), 403);

        return $next($request);
    }
}
