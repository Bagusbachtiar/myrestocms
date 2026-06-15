<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MidtransService
{
    private string $serverKey;
    private string $snapUrl;

    public function __construct()
    {
        $this->serverKey = config('midtrans.server_key', '');
        $this->snapUrl   = config('midtrans.sandbox')
            ? 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            : 'https://app.midtrans.com/snap/v1/transactions';
    }

    public function createSnapToken(array $data): array
    {
        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->post($this->snapUrl, $data);

            return $response->json() ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function verifyNotification(array $data): bool
    {
        $expected = hash('sha512',
            ($data['order_id']     ?? '') .
            ($data['status_code']  ?? '') .
            ($data['gross_amount'] ?? '') .
            $this->serverKey
        );

        return hash_equals($expected, $data['signature_key'] ?? '');
    }

    public function getTransactionStatus(string $orderId): array
    {
        $url = config('midtrans.sandbox')
            ? "https://api.sandbox.midtrans.com/v2/{$orderId}/status"
            : "https://api.midtrans.com/v2/{$orderId}/status";

        try {
            $response = Http::withBasicAuth($this->serverKey, '')->get($url);
            return $response->json() ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function extractChannel(array $data): array
    {
        $type    = $data['payment_type'] ?? 'unknown';
        $bank    = $data['bank'] ?? ($data['acquirer'] ?? ($data['store'] ?? null));
        $vaNum   = null;

        // VA bank + number live in va_numbers array
        if ($type === 'bank_transfer' && ! empty($data['va_numbers'][0])) {
            $bank  = $data['va_numbers'][0]['bank'] ?? $bank;
            $vaNum = $data['va_numbers'][0]['va_number'] ?? null;
        }

        $vaLabels = ['BNI' => 'BNI Virtual Account', 'BCA' => 'BCA Virtual Account', 'BRI' => 'BRI Virtual Account', 'MANDIRI' => 'Mandiri Virtual Account', 'PERMATA' => 'Permata Virtual Account'];
        $csLabels = ['alfamart' => 'Alfamart', 'indomaret' => 'Indomaret'];

        $label = match(true) {
            $type === 'gopay'         => 'GoPay',
            $type === 'qris'          => 'QRIS',
            $type === 'shopeepay'     => 'ShopeePay',
            $type === 'credit_card'   => 'Credit Card',
            $type === 'bank_transfer' && $bank !== null => $vaLabels[strtoupper($bank)] ?? strtoupper($bank) . ' Virtual Account',
            $type === 'cstore' && $bank !== null        => $csLabels[strtolower($bank)] ?? ucfirst($bank),
            default => ucwords(str_replace('_', ' ', $type)),
        };

        return ['method' => $type, 'label' => $label, 'va_number' => $vaNum];
    }

    public function isPaid(string $txStatus, string $fraudStatus = 'accept'): bool
    {
        return ($txStatus === 'capture' && $fraudStatus === 'accept')
            || $txStatus === 'settlement';
    }

    public function isFailed(string $txStatus): bool
    {
        return in_array($txStatus, ['deny', 'cancel', 'expire', 'failure']);
    }
}
