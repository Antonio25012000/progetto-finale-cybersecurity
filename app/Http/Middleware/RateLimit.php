<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class RateLimit
{
    protected $maxAttempts = 10;        // Numero massimo di richieste consentite nel periodo
    protected $decaySeconds = 60;       // Durata della finestra in secondi (60 secondi)
    protected $blockDuration = 300;     // Durata del blocco IP in secondi (300 secondi = 5 minuti)

    public function handle(Request $request, Closure $next)
    {
        $key = $this->resolveRequestSignature($request);

        $blockedKey = "blocked_ip:{$key}";
        $attemptsKey = "ip_attempts:{$key}";

        // 🔹 Se l'IP è già bloccato
        if (Cache::has($blockedKey)) {
            Log::warning("Richiesta bloccata da IP già bannato", [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'user_agent' => $request->header('User-Agent'),
            ]);
            abort(429);
        }

        $attempts = Cache::get($attemptsKey, 0);

        if ($attempts == 0) {
            Cache::put($attemptsKey, 1, $this->decaySeconds);
        } else {
            Cache::increment($attemptsKey);
            Cache::put($attemptsKey, $attempts + 1, $this->decaySeconds);
        }

        // 🔹 Se si supera il limite → logghiamo il possibile DoS
        if ($attempts + 1 > $this->maxAttempts) {
            Cache::put($blockedKey, true, $this->blockDuration);

            Log::error("⚠️ Possibile tentativo di DoS rilevato", [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'attempts' => $attempts + 1,
                'limit' => $this->maxAttempts,
                'user_agent' => $request->header('User-Agent'),
            ]);

            abort(429);
        }

        return $next($request);
    }

    protected function resolveRequestSignature(Request $request): string
    {
        return sha1($request->ip());
    }
}