<?php

namespace App\Http\Middleware;

use App\Services\FeatureService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeature
{
    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        if (!FeatureService::enabled($featureKey)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Fitur ini tidak tersedia pada paket langganan cabang Anda saat ini.'
                ], 403);
            }

            return redirect()
                ->route('settings.index')
                ->with('error', 'Fitur terkunci pada paket aktif Anda. Silakan aktifkan toggle fitur atau upgrade paket.');
        }

        return $next($request);
    }
}
