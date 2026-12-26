<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Exige que el usuario tenga una empresa asociada antes de usar los módulos del negocio. */
class EnsureCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user->currentCompany() === null) {
            if ($user->can('manage-profile') && ! $request->is('api/*')) {
                return redirect()->route('company.edit')->with('warning', 'Primero registra los datos de tu empresa.');
            }
            abort(403, 'Tu cuenta no está asociada a ninguna empresa.');
        }

        return $next($request);
    }
}
