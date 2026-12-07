<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /**
     * @return array{successful: bool, response: ?string, error: ?string}
     */
    public function send(string $recipient, string $message): array
    {
        $token = trim((string) config('services.fonnte.token', ''));

        if ($token === '') {
            return [
                'successful' => false,
                'response' => null,
                'error' => 'FONNTE_TOKEN belum dikonfigurasi.',
            ];
        }

        if (preg_match('/^[1-9][0-9]{7,14}$/D', $recipient) !== 1) {
            return [
                'successful' => false,
                'response' => null,
                'error' => 'Nomor WhatsApp Owner harus memakai format internasional tanpa tanda atau spasi.',
            ];
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => $token])
                ->connectTimeout(5)
                ->timeout(10)
                ->post('https://api.fonnte.com/send', [
                    'target' => $recipient,
                    'message' => $message,
                ]);
        } catch (ConnectionException) {
            return [
                'successful' => false,
                'response' => null,
                'error' => 'Koneksi ke layanan WhatsApp gagal atau timeout.',
            ];
        }

        $responseBody = str_replace($token, '[redacted]', $response->body());
        $providerResponse = $response->json();
        $sent = $response->successful()
            && is_array($providerResponse)
            && ($providerResponse['status'] ?? false) === true;

        return [
            'successful' => $sent,
            'response' => $responseBody,
            'error' => $sent
                ? null
                : ($response->successful()
                    ? 'Fonnte menolak pengiriman pesan.'
                    : "Fonnte mengembalikan HTTP {$response->status()}."),
        ];
    }
}
