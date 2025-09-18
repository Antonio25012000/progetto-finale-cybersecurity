# CHALLENGE 3: Logs mancanti per operazioni critiche

In caso di problemi e attacchi ricevuti non si hanno informazioni circa l’accaduto
violando i principi di accountability e non-repudiation.

Sui tentativi precedenti di DoS non si può risalire al colpevole

## Mitigazione

Implementare i Log delle operazioni critiche:
- login/registrazione/logout
- creazione/modifica/eliminazione articolo
- assegnazione/cambi di ruolo


Laravel già emette eventi (Illuminate\Auth\Events\Login, Logout, Registered).
Puoi agganciarli con FortifyServiceProvider.

Andiamo in `app/Providers/FortifyServiceProvider.php` e aggiungiamo il log per la registrazione, login e logout (in fondo al metodo `boot()`).

```php
Event::listen(Login::class, function ($event) {
    Log::info('User login', [
        'user_id' => $event->user->id,
        'email'   => $event->user->email,
        'ip'      => request()->ip(),
    ]);
});

Event::listen(Logout::class, function ($event) {
    Log::info('User logout', [
        'user_id' => $event->user->id,
        'email'   => $event->user->email,
        'ip'      => request()->ip(),
    ]);
});

Event::listen(Registered::class, function ($event) {
    Log::info('User registered', [
        'user_id' => $event->user->id,
        'email'   => $event->user->email,
        'ip'      => request()->ip(),
    ]);
});
```

Quando un utente si registra, oppure effettua login/logout nel file `storage/logs/laravel.log` troveremo:

```txt
[2025-09-15 14:02:11] local.INFO: User registered {"user_id":12,"email":"nuovo.utente@example.com","ip":"192.168.1.50"}
[2025-09-15 14:05:32] local.INFO: User login {"user_id":12,"email":"nuovo.utente@example.com","ip":"192.168.1.50"}
[2025-09-15 14:15:47] local.INFO: User logout {"user_id":12,"email":"nuovo.utente@example.com","ip":"192.168.1.50"}
```

Ora andiamo nell'`ArticleController` e lo aggiungeremo per la creazione/modifica/eliminazione dell'articolo:

Nel metodo `store`:
```php
Log::info('Articolo creato', [
    'article_id' => $article->id,
    'title'      => $article->title,
    'user_id'    => Auth::id(),
    'ip'         => request()->ip(),
]);
```

Nel metodo `update`:
```php
Log::info('Articolo aggiornato', [
    'article_id' => $article->id,
    'title'      => $article->title,
    'user_id'    => Auth::id(),
    'ip'         => request()->ip(),
]);
```

Nel metodo `destroy`:
```php
Log::info('Articolo eliminato', [
    'article_id' => $id,
    'title'      => $title,
    'user_id'    => Auth::id(),
    'ip'         => request()->ip(),
]);
```

Adesso ogni volta che verrà creato/modificato/eliminato un articolo in `storage/logs/laravel.log` avremo:

```txt
[2025-09-15 12:34:56] local.INFO: Articolo creato {"article_id":5,"title":"Titolo","user_id":1,"ip":"127.0.0.1"}
[2025-09-15 12:35:10] local.INFO: Articolo aggiornato {"article_id":5,"title":"Titolo Modificato","user_id":1,"ip":"127.0.0.1"}
[2025-09-15 12:36:20] local.INFO: Articolo eliminato {"article_id":5,"title":"Titolo Modificato","user_id":1,"ip":"127.0.0.1"}
```

Adesso eseguiremo lo stesso procedimento anche per i cambi di ruolo nell'`AdminController` nei metodi `setAdmin`, `setRevisor`, `setWriter`:

Nel metodo `setAdmin`:
```php
Log::info('Assegnato ruolo ADMIN', [
    'target_user_id' => $user->id,
    'target_email'   => $user->email,
    'changed_by'     => Auth::id(),
    'ip'             => request()->ip(),
]);
```

Nel metodo `setRevisor`:
```php
Log::info('Assegnato ruolo REVISOR', [
    'target_user_id' => $user->id,
    'target_email'   => $user->email,
    'changed_by'     => Auth::id(),
    'ip'             => request()->ip(),
]);
```

Nel metodo `setWriter`:
```php
Log::info('Assegnato ruolo WRITER', [
    'target_user_id' => $user->id,
    'target_email'   => $user->email,
    'changed_by'     => Auth::id(),
    'ip'             => request()->ip(),
]);
```

Ogni volta che un admin cambia un ruolo, in `storage/logs/laravel.log` troveremo:

```txt
[2025-09-15 12:40:12] local.INFO: Assegnato ruolo ADMIN {"target_user_id":5,"target_email":"user@example.com","changed_by":1,"ip":"127.0.0.1"}
[2025-09-15 12:41:22] local.INFO: Assegnato ruolo REVISOR {"target_user_id":6,"target_email":"user2@example.com","changed_by":1,"ip":"127.0.0.1"}
[2025-09-15 12:42:05] local.INFO: Assegnato ruolo WRITER {"target_user_id":7,"target_email":"user3@example.com","changed_by":1,"ip":"127.0.0.1"}
```

Adesso, per loggare i tentativi di `DOS` possiamo implementare i log nel nostro middleware RateLimit:

```php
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
```

Adesso verranno generati 2 tipi di logs a seconda del caso.

Esempi di log:

1) Quando un IP viene bloccato per superamento limiti:

```txt
[2025-09-15 16:20:10] local.ERROR: ⚠️ Possibile tentativo di DoS rilevato {"ip":"192.168.1.50","url":"https://internal.admin/login","attempts":12,"limit":10,"user_agent":"curl/8.0.1"}
```

2) Quando un IP già bloccato prova di nuovo:

```txt
[2025-09-15 16:20:15] local.WARNING: Richiesta bloccata da IP già bannato {"ip":"192.168.1.50","url":"https://internal.admin/login","user_agent":"curl/8.0.1"}
```