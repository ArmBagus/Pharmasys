<?php

namespace App\Http\Middleware;

use App\Services\FeatureService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (!FeatureService::enabled($feature)) {
            abort(403, 'Fitur ini tidak aktif pada paket langganan Anda.');
        }

        return $next($request);
    }
}
