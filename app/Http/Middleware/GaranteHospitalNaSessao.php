<?php

namespace App\Http\Middleware;

use App\Models\Hospital;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GaranteHospitalNaSessao
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Hospital::daSessao() === null) {
            return response()->view('errors.403', [], 403);
        }

        return $next($request);
    }
}
