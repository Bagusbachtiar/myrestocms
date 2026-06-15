<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DokuService
{
    private string $clientId;
    private string $secretKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->clientId  = config('doku.client_id', '');
        $this->secretKey = config('doku.secret_key', '');
        $this->baseUrl   = config('doku.sandbox')
            ? 'https://api-sandbox.doku.com'
            : 'https://api.doku.com';
    }

    public function createPayment(array $data): array
    {
        $path      = '/checkout/v1/payment';
        $requestId = (string) Str::uuid();
        $timestamp = now()->toIso8601String();
        $body      = json_encode($data);

        $headers  = $this->buildHeaders($path, $requestId, $timestamp, $body);

        try {
            $response = Http::withHeaders($headers)
                ->withBody($body, 'application/json')
                ->post("{$this->baseUrl}{$path}");

            return $response->json() ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function verifyNotification(Request $request): bool
    {
        $clientId  = $request->header('Client-Id', '');
        $requestId = $request->header('Request-Id', '');
        $timestamp = $request->header('Request-Timestamp', '');
        $received  = $request->header('Signature', '');

        if ($clientId !== $this->clientId) {
            return false;
        }

        $body      = $request->getContent();
        $digest    = base64_encode(hash('sha256', $body, true));
        $component = implode("\n", [
            "Client-Id:{$clientId}",
            "Request-Id:{$requestId}",
            "Request-Timestamp:{$timestamp}",
            "Request-Target:/payment/notify",
            "Digest:{$digest}",
        ]);

        $expected = 'HMACSHA256=' . base64_encode(
            hash_hmac('sha256', $component, $this->secretKey, true)
        );

        return hash_equals($expected, $received);
    }

    private function buildHeaders(string $path, string $requestId, string $timestamp, string $body): array
    {
        $digest    = base64_encode(hash('sha256', $body, true));
        $component = implode("\n", [
            "Client-Id:{$this->clientId}",
            "Request-Id:{$requestId}",
            "Request-Timestamp:{$timestamp}",
            "Request-Target:{$path}",
            "Digest:{$digest}",
        ]);

        $signature = 'HMACSHA256=' . base64_encode(
            hash_hmac('sha256', $component, $this->secretKey, true)
        );

        return [
            'Client-Id'         => $this->clientId,
            'Request-Id'        => $requestId,
            'Request-Timestamp' => $timestamp,
            'Signature'         => $signature,
            'Content-Type'      => 'application/json',
        ];
    }
}
