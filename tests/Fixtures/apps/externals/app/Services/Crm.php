<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class Crm
{
    private Client $guzzle;

    private string $geoUrl;

    public function __construct()
    {
        $this->guzzle = new Client(['base_uri' => 'https://hooks.example.com/api/']);
        $this->geoUrl = config('services.geo.url');
    }

    public function push(): void
    {
        Http::baseUrl(config('services.crm.url'))->post('/leads');
        $this->client()->post('/notes');
        $this->guzzle->request('POST', 'events');
        Http::get($this->geoUrl.'/lookup');
    }

    public function pull(): void
    {
        $request = Http::withToken('t')->baseUrl('https://search.example.com');
        $request->get('/leads');
        $this->guzzle->get('https://status.example.com/ping');
        Http::get(config('app.feed_url'));
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.crm.url'))->acceptJson();
    }
}
