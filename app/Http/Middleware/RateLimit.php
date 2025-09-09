<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class RateLimit
{
    // Numero massimo di richieste consentite nel periodo
    protected $maxAttempts = 100;

    // Durata della finestra in secondi (esempio: 60 secondi)
    protected $decaySeconds = 60;

    // Durata del blocco IP in secondi (esempio: 300 secondi = 5 minuti)
    protected $blockDuration = 300;

    public function handle(Request $request, Closure $next)
    {
        // Genera una chiave univoca per il client (qui uso IP)
        $key = $this->resolveRequestSignature($request);

        $blockedKey = "blocked_ip:{$key}";
        $attemptsKey = "ip_attempts:{$key}";

        // Se l'IP è bloccato, blocca subito la richiesta
        if (Cache::has($blockedKey)) {
            Log::info("RateLimit middleware attivato per IP: " . $request->ip());
            abort(429, 'Accesso negato: troppe richieste dal tuo IP, riprova più tardi.');
        }

        // Incrementa il contatore delle richieste
        $attempts = Cache::increment($attemptsKey);

        if ($attempts == 1) {
            // Se è la prima richiesta, imposta il timeout per il contatore
            Cache::put($attemptsKey, 1, $this->decaySeconds);
        }

        // Se supera la soglia, blocca l'IP temporaneamente
        if ($attempts > $this->maxAttempts) {
            Cache::put($blockedKey, true, $this->blockDuration);
            abort(429, 'Accesso negato: troppe richieste dal tuo IP, riprova più tardi.');
        }

        // Altrimenti prosegui con la richiesta
        return $next($request);
    }

    /**
     * Genera una chiave univoca per la richiesta, qui basata sull'IP client.
     */
    protected function resolveRequestSignature(Request $request): string
    {
        return sha1($request->ip());
    }
}

