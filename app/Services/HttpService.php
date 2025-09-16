<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Auth;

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