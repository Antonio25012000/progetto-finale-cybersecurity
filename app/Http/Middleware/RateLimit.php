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
        // Genera una chiave univoca per il client (qui basata sull'IP)
        $key = $this->resolveRequestSignature($request);

        // Chiavi per il contatore delle richieste e il blocco IP
        $blockedKey = "blocked_ip:{$key}";
        $attemptsKey = "ip_attempts:{$key}";

        // Se l'IP è bloccato, abortiamo subito con 429
        if (Cache::has($blockedKey)) {
            Log::info("IP bloccato: " . $request->ip());
            abort(429);
        }

        // Recupera il numero attuale di tentativi
        $attempts = Cache::get($attemptsKey, 0);

        // Se è il primo tentativo, metti il contatore con scadenza
        if ($attempts == 0) {
            Cache::put($attemptsKey, 1, $this->decaySeconds);  // Imposta il contatore con scadenza di $this->decaySeconds
        } else {
            // Incrementa i tentativi e prolungane la scadenza
            Cache::increment($attemptsKey);  
            Cache::put($attemptsKey, $attempts + 1, $this->decaySeconds); // Rinnova la scadenza
        }

        // Se il numero di tentativi supera il limite, blocca l'IP per il periodo specificato
        if ($attempts + 1 > $this->maxAttempts) {
            Cache::put($blockedKey, true, $this->blockDuration); // Blocca l'IP
            Log::warning("Blocco IP attivato per l'IP: " . $request->ip());
            abort(429);
        }

        return $next($request);
    }

    /**
     * Genera una chiave univoca per la richiesta (basata sull'IP).
     */
    protected function resolveRequestSignature(Request $request): string
    {
        return sha1($request->ip());
    }
}