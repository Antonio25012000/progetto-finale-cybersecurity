<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use App\Services\HttpService;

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