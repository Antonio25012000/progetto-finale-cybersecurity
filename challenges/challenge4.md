# CHALLENGE 4: Manomissione Input

Esiste la funzionalità di suggerimento news recenti in fase di scrittura dell'articolo per prendere ispirazione. E' presente un menu a scelta facilmente alterabile da ispeziona elemento.

### ⚠️ **Nota**:
Nel file `.env` è presente la api key del servizio `NewsApi`, possiamo crearne una nostra e sostituirla.

### Attacco
L'utente malintenzionato con un minimo di conoscenza del sistema cambia l'url e prova a far lanciare al server una richiesta che lui non sarebbe autorizzato (SSRF attack).

Per esempio il server recupera dei dati sugli utenti da un altro server in esecuzione
sulla porta 8001.

![Manomissione Input](../images/hacktest_challenge4.png)

Supponiamo inoltre che ci sia una misconfiguration a livello di `CORS` (`config/cors.php`) che quindi permetta richieste da domini esterni, utile quando frontend e backend sono separati ma se non opportunamente configurato risulta essere un grave problema.


## Mitigazione

Configurazione corretta del file `cors.php`:

```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'], // limita solo alle API

    'allowed_methods' => ['GET', 'POST'], // o aggiungiamo PUT, DELETE se realmente usati

    'allowed_origins' => ['http://cyber.blog:8000'], // frontend locale

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Content-Type',
        'X-Requested-With',
        'Authorization',
        'Accept'
    ],

    'exposed_headers' => [],

    'max_age' => 3600, // cache di un’ora

    'supports_credentials' => true, // ok, perché non usiamo '*'

];
```

Adesso lavorariamo su `App/Livewire/LatestNews.php` migliorando la funzionalità, la validazione ecc..

**PROBLEMI ATTUALI**
- Accetta direttamente un URL dal client ($selectedApi), anche se lo validi con filter_var. → rischio SSRF.

- Non hai whitelist di “API key” → es. internal_finance o newsapi, quindi gli utenti possono sempre tentare un URL arbitrario.

- Nessun controllo sul ruolo dell’utente.

Creiamo un file di configurazione dove ci sarà la mappatura delle chiavi che corrisponderanno agli URL, nella cartella `config` creiamo `news.php` e inseriamo:

```php
<?php

return [
    'sources' => [
        'newsapi' => 'https://newsapi.org/v2/top-headlines?country=it&apiKey=' . env('NEWSAPI_KEY'),
        'internal_finance' => 'http://internal.finance:8001/user-data.php',
    ],
];
```

Poi in `App/Livewire/LatestNews.php` usiamo le `keys` invece degli *URL*, aggiungiamo validazioni e controllo dei ruoli:

```php
class LatestNews extends Component
{
    public $selectedApi = 'newsapi'; // default
    public $news;

    protected $httpService;

    public function __construct()
    {
        $this->httpService = app(HttpService::class);
    }

    public function fetchNews()
    {
        $sources = Config::get('news.sources', []);

        // Validazione: la chiave deve esistere in config/news.php
        if (!array_key_exists($this->selectedApi, $sources)) {
            $this->news = ['error' => 'Source not allowed'];
            return;
        }

        // Recupera URL dalla config
        $url = $sources[$this->selectedApi];

        // Passa a HttpService (che farà altri controlli)
        $this->news = json_decode($this->httpService->getRequest($url), true);
    }

    public function render()
    {
        return view('livewire.latest-news');
    }
}
```

Adesso lavorariamo su `App/Services/HttpService.php` giocando sui ruoli (Es. anche se è permesso fare request a *internal.finance*, se non sei admin ti dovrebbe bloccare, di solito l’hacker ha solo privilegi di writer).

Qui giochiamo sui ruoli:

```php
class HttpService
{
    protected $client;
    protected $allowedDomains = ['newsapi.org'];
    protected $internalDomains = ['internal.finance'];
    protected $allowedProtocols = ['http', 'https'];
    protected $refererHeader;

    public function __construct()
    {
        $this->refererHeader = config('app.url');
        $this->client = new Client();
    }

    public function getRequest($url)
    {
        $parsedUrl = parse_url($url);

        // Validate protocol
        if (!isset($parsedUrl['scheme']) || !in_array($parsedUrl['scheme'], $this->allowedProtocols)) {
            return json_encode(['error' => 'Protocol not allowed']);
        }

        // Validate domain
        if (!isset($parsedUrl['host'])) {
            return json_encode(['error' => 'Invalid host']);
        }

        $host = $parsedUrl['host'];

        // Controllo se è dominio interno
        if (in_array($host, $this->internalDomains)) {
            // Solo admin può accedere
            if (!Auth::check() || Auth::user()->role !== 'admin') {
                return json_encode(['error' => 'Unauthorized: only admin can access internal sources']);
            }
        } elseif (!in_array($host, $this->allowedDomains)) {
            return json_encode(['error' => 'Domain not allowed']);
        }

        $options['headers'] = ['Referer' => $this->refererHeader];

        try {
            $response = $this->client->request('GET', $url, $options);
            return $response->getBody()->getContents();
        } catch (RequestException $e) {
            return json_encode(['error' => $e->getMessage()]);
        }
    }
}
```

Nella vista, usiamo le `keys` invece degli URL:

```html
<select wire:model="selectedApi" id="apiSelect" class="form-select">
    <option value="">Choose country</option>
    <option value="newsapi">NewsAPI - IT</option>
    <option value="newsapi_gb">NewsAPI - UK</option>
    <option value="newsapi_us">NewsAPI - US</option>
</select>
```

### Risultato:

- Niente URL arbitrari dal client: solo chiavi predefinite in config/news.php.

- Validazione forte lato Livewire.

- Controllo ruoli lato HttpService → anche se un writer forza internal_finance, viene bloccato.

- Risposte sempre JSON, più sicure e consistenti.

![Manomissione Input](../images/hacktest_failed_challenge4.png)