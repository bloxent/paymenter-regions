<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Somebody comes in: their money and their language, once. */
class Welcome
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->hasSession() && ! session()->has('bxregions.done') && ! $request->is('admin', 'admin/*', 'extensions/*', 'livewire/*', 'api/*')) {
            session(['bxregions.done' => true]);
            if ($country = Regions::country(Auth::user())) {
                Regions::dress($country);
            }
        }

        return $next($request);
    }
}
