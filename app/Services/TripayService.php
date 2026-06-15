<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TripayService
{
    private string $apiKey;
    private string $privateKey;
    private string $merchantCode;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey        = config('tripay.api_key', '');
        $this->privateKey    = config('tripay.private_key', '');
        $this->merchantCode  = config('tripay.merchant_code', '');
        $this->baseUrl       = config('tripay.sandbox')
            ? 'https://tripay.co.id/api-sandbox'
            : 'https://tripay.co.id/api';
    }

    public function getChannels(): array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->get("{$this->baseUrl}/payment/channel");

            return collect($response->json('data', []))
                ->where('active', true)
                ->values()
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }

    public function createTransaction(array $data): array
    {
        $signature = hash_hmac(
            'sha256',
            $this->merchantCode . $data['merchant_ref'] . $data['amount'],
            $this->privateKey
        );

        $response = Http::withToken($this->apiKey)
            ->post("{$this->baseUrl}/transaction/create", array_merge($data, [
                'merchant_code' => $this->merchantCode,
                'signature'     => $signature,
            ]));

        return $response->json();
    }

    public function getTransaction(string $reference): array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->get("{$this->baseUrl}/transaction/detail", ['reference' => $reference]);

            return $response->json();
        } catch (\Throwable) {
            return [];
        }
    }

    public function verifyCallback(string $body, string $signature): bool
    {
        return hash_equals(
            hash_hmac('sha256', $body, $this->privateKey),
            $signature
        );
    }
}
