# PROGETTO CYBERSECURITY *Antonio Napoletano*

## CHALLENGE 1: Rate limiter mancante

![DoS SH Script](images/dos_script.png)

### Script di Simulazione DoS (Denial of Service)

Questo script Bash esegue una simulazione di attacco **DoS (Denial of Service)** contro un endpoint di ricerca HTTP, a scopo **didattico e di test**.  
Utilizza `curl` per inviare migliaia di richieste GET in parallelo verso l’API, consentendo di valutare la **resistenza del backend** a un traffico eccessivo.

> ⚠️ **Attenzione**: questo script è destinato esclusivamente a test locali, in ambienti controllati.  
> ⚠️ L’utilizzo su server non autorizzati è **vietato** e può essere **perseguibile legalmente**.

---

### Endpoint di destinazione

```http://cyber.blog:8000/articles/search?query=```

---

### Funzionamento

- Invia **5000 richieste GET** all’endpoint, tutte con lo stesso parametro di query: `query=hacked`
- Le richieste sono inviate **in parallelo** (background) per aumentare la pressione sul server
- L’output delle richieste viene scartato (`> /dev/null`) per massimizzare le prestazioni
- Lo script utilizza `wait` per attendere il completamento di tutte le richieste prima di stampare il messaggio finale

---

![DoS SH Script](images/dos_eseguito.png)

![DoS SH Script](images/dos_eseguito2.png)

## Mitigazione

- Prevedere una protezione globale e/o protezioni specifiche per funzionalità pubbliche facilmente accessibili esternamente.
- Verificare se è già presente un meccanismo di **rate limiting** per il sistema di autenticazione utilizzato (es. Fortify) e, in caso affermativo, adattarlo alle proprie esigenze.
- Creare un **Rate limiter** specifico per l’endpoint `/article/search`, in quanto è un’operazione pubblica.
- Valutare se sia necessario implementare un **Rate limiter globale**.
- Includere un blocco temporaneo per indirizzi IP che superano le soglie di accesso consentite.

## Protezione globale e/o per funzionalità pubbliche

Laravel usa i middleware per gestire il traffico. Per proteggere tutte le rotte pubbliche (come la ricerca `/articles/search`), possiamo applicare throttle middleware personalizzati.

```php
Route::middleware(['throttle:search'])->get('/articles/search', [ArticleController::class, 'search'])->name('articles.search');
```

Questa istruzione definisce una **route HTTP GET** per l’endpoint `/articles/search`.

- `Route::middleware(['throttle:search'])`: applica un **middleware di tipo throttle** con la configurazione chiamata `search`.  
  Questo middleware serve a **limitare il numero di richieste** che un client può fare a questo endpoint in un determinato intervallo di tempo, proteggendo così il sistema da sovraccarichi o attacchi di tipo DoS (Denial of Service).

- `get('/articles/search', [ArticleController::class, 'search'])`: specifica che per le richieste GET verso `/articles/search` deve essere chiamato il metodo `search` della classe `ArticleController`.

In sintesi, questa route consente di eseguire ricerche di articoli limitando il numero di richieste per utente/IP secondo la regola di throttling definita come `search`.

## Configurazione del Rate Limiter con Laravel Fortify

Se si usa **Laravel Fortify** per l’autenticazione, Fortify include già un **rate limiter** per login, registrazione, 2FA, ecc.

### Come e dove configurarlo

Apriamo il file:

`app/Providers/FortifyServiceProvider.php`

Aggiungiamo nel metodo `boot()`

```php
RateLimiter::for('search', function (Request $request) {
    return Limit::perMinute(10)->by($request->ip());
});
```

### Capire se serve un rate limiter globale

Possiamo aggiungere un rate limiter globale a tutte le rotte pubbliche.

Nel file: `bootstrap/app.php` all'interno di:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'admin' => App\Http\Middleware\UserIsAdmin::class,
        'revisor' => App\Http\Middleware\UserIsRevisor::class,
        'writer' => App\Http\Middleware\UserIsWriter::class,
        'admin.local'=> App\Http\Middleware\OnlyLocalAdmin::class
    ]);
})
```

Aggiungiamo:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(RateLimit::class); // <- Rate Limiter
    $middleware->alias([
        'admin' => App\Http\Middleware\UserIsAdmin::class,
        'revisor' => App\Http\Middleware\UserIsRevisor::class,
        'writer' => App\Http\Middleware\UserIsWriter::class,
        'admin.local'=> App\Http\Middleware\OnlyLocalAdmin::class
    ]);
})
```

Adesso la rotta `/articles/search` potrà ritornare ad essere:

```php
Route::get('/articles/search', [ArticleController::class, 'search'])->name('articles.search');
```

### Come funziona nel global middleware RateLimit

Ogni richiesta passa prima dal middleware RateLimit.

Il middleware conta e limita le richieste in base all’IP.

Se superi la soglia, riceverai errore 429.

Altrimenti la richiesta continua normalmente.

### Blocco IP Temporaneo

```php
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
```