<?php

namespace App\Http\Middleware;

use App\Domain\Empresa\CurrentEmpresa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentEmpresa
{
    public function __construct(private readonly CurrentEmpresa $currentEmpresa) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $empresaId = $request->user()?->empresa_id;

        if ($empresaId === null) {
            if ($request->is('api/*')) {
                abort(403, 'User is not assigned to a company.');
            }

            return $next($request);
        }

        $this->currentEmpresa->setId((int) $empresaId);

        try {
            return $next($request);
        } finally {
            $this->currentEmpresa->clear();
        }
    }
}
