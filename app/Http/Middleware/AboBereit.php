<?php

namespace App\Http\Middleware;

use App\Services\Abo\AboKonfiguration;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Fehlen die Abo-Stripe-Keys, zeigt die Anmeldestrecke eine verständliche Meldung (503) statt eines Fehlers. */
class AboBereit
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($problem = AboKonfiguration::problem()) {
            Log::error('Abo: Anmeldestrecke ist aus. ' . $problem);

            return response()->view('abo-nicht-verfuegbar', [], 503);
        }

        return $next($request);
    }
}
