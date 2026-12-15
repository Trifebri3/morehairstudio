<?php

namespace App\Domains\WhatsApp\Providers;

use App\Domains\WhatsApp\Contracts\WhatsAppProviderInterface;
use App\Domains\WhatsApp\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FonnteWhatsAppProvider implements WhatsAppProviderInterface
{
    protected $token;
    protected $isMock = false;

    public function __construct(array $config)
    {
        $this->token = $config['token'] ?? null;
        $this->isMock = empty($this->token) || !empty($config['mock']);
    }

    protected function normalizeTarget(string $to): string
    {
        $clean = preg_replace('/[^0-9]/', '', $to);
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        }
        return $clean;
    }

    public function sendMessage(string $to, string $text, ?int $bookingId = null): array
    {
        $cleanTo = $this->normalizeTarget($to);

        $msgRecord = WhatsAppMessage::create([
            'booking_id' => $bookingId,
            'provider' => 'fonnte',
            'direction' => 'OUTBOUND',
            'message_type' => 'text',
            'recipient' => $cleanTo,
            'body' => $text,
            'status' => 'SENT',
            'sent_at' => Carbon::now()
        ]);

        if ($this->isMock) {
            Log::info("Fonnte WhatsApp API (MOCK) text to {$cleanTo}: {$text}");
            return ['success' => true, 'message_id' => 'mock_fn_' . uniqid()];
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(20)
                ->withHeaders(['Authorization' => $this->token])
                ->post('https://api.fonnte.com/send', [
                    'target' => $cleanTo,
                    'message' => $text
                ]);

            $payload = $response->json();
            $success = $response->successful() && (($payload['status'] ?? false) === true);
            $msgId = $payload['id'][0] ?? null;

            $msgRecord->update([
                'external_message_id' => $msgId,
                'status' => $success ? 'SENT' : 'FAILED',
                'payload' => $payload,
                'error_message' => $success ? null : ($payload['reason'] ?? 'API Error')
            ]);

            if (!$success) {
                \App\Services\ItReportAndAlertService::sendIncidentAlert(
                    'whatsapp_delivery_failed',
                    'high',
                    'Pengiriman Pesan WhatsApp (Fonnte) Gagal',
                    [
                        'Provider' => 'Fonnte',
                        'Target' => $cleanTo,
                        'Booking ID' => $bookingId ?: '-',
                        'HTTP Status' => $response->status(),
                        'Alasan / Error' => $payload['reason'] ?? 'API Error',
                    ],
                    'fonnte_fail_' . ($payload['reason'] ?? 'api')
                );
            }

            return ['success' => $success, 'message_id' => $msgId, 'payload' => $payload];
        } catch (\Exception $e) {
            Log::error("Fonnte API error: " . $e->getMessage());
            $msgRecord->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage()
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function sendTemplate(string $to, string $templateName, array $components = [], string $language = 'id', ?int $bookingId = null): array
    {
        $cleanTo = $this->normalizeTarget($to);

        $body = "Template: {$templateName}";
        if (!empty($components)) {
            $body .= " " . json_encode($components);
        }

        $msgRecord = WhatsAppMessage::create([
            'booking_id' => $bookingId,
            'provider' => 'fonnte',
            'direction' => 'OUTBOUND',
            'message_type' => 'template',
            'recipient' => $cleanTo,
            'template_name' => $templateName,
            'body' => $body,
            'status' => 'SENT',
            'sent_at' => Carbon::now()
        ]);

        if ($this->isMock) {
            Log::info("Fonnte WhatsApp API (MOCK) template {$templateName} to {$cleanTo}");
            return ['success' => true, 'message_id' => 'mock_fn_' . uniqid()];
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(20)
                ->withHeaders(['Authorization' => $this->token])
                ->post('https://api.fonnte.com/send', [
                    'target' => $cleanTo,
                    'message' => $body
                ]);

            $payload = $response->json();
            $success = $response->successful() && (($payload['status'] ?? false) === true);
            $msgId = $payload['id'][0] ?? null;

            $msgRecord->update([
                'external_message_id' => $msgId,
                'status' => $success ? 'SENT' : 'FAILED',
                'payload' => $payload,
                'error_message' => $success ? null : ($payload['reason'] ?? 'API Error')
            ]);

            if (!$success) {
                \App\Services\ItReportAndAlertService::sendIncidentAlert(
                    'whatsapp_delivery_failed',
                    'high',
                    'Pengiriman Pesan WhatsApp (Fonnte) Gagal',
                    [
                        'Provider' => 'Fonnte',
                        'Target' => $cleanTo,
                        'Booking ID' => $bookingId ?: '-',
                        'HTTP Status' => $response->status(),
                        'Alasan / Error' => $payload['reason'] ?? 'API Error',
                    ],
                    'fonnte_fail_' . ($payload['reason'] ?? 'api')
                );
            }

            return ['success' => $success, 'message_id' => $msgId, 'payload' => $payload];
        } catch (\Exception $e) {
            Log::error("Fonnte API error: " . $e->getMessage());
            $msgRecord->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage()
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function sendMedia(string $to, string $mediaUrl, string $type, ?int $bookingId = null, ?string $caption = null): array
    {
        $cleanTo = $this->normalizeTarget($to);
        $captionText = $caption ?: "QR Code Reservasi - MORE Hair Studio";

        $msgRecord = WhatsAppMessage::create([
            'booking_id' => $bookingId,
            'provider' => 'fonnte',
            'direction' => 'OUTBOUND',
            'message_type' => 'media',
            'recipient' => $cleanTo,
            'body' => ($caption ? $caption : "Media: {$mediaUrl} (Type: {$type})"),
            'status' => 'SENT',
            'sent_at' => Carbon::now()
        ]);

        if ($this->isMock) {
            Log::info("Fonnte WhatsApp API (MOCK) media to {$cleanTo}: {$mediaUrl}");
            return ['success' => true, 'message_id' => 'mock_fn_' . uniqid()];
        }

        try {
            $isLocalHost = str_contains($mediaUrl, '127.0.0.1') || str_contains($mediaUrl, 'localhost');

            if ($isLocalHost && preg_match('/qr_([A-Z0-9-]+)\.png/i', $mediaUrl, $m)) {
                $mediaUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($m[1]);
            }

            $localFile = $this->getLocalPath($mediaUrl);

            if ($localFile && !$isLocalHost) {
                $response = Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $this->token])
                    ->attach('file', file_get_contents($localFile), basename($localFile))
                    ->post('https://api.fonnte.com/send', [
                        'target' => $cleanTo,
                        'message' => $captionText
                    ]);
            } else {
                $response = Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $this->token])
                    ->post('https://api.fonnte.com/send', [
                        'target' => $cleanTo,
                        'url' => $mediaUrl,
                        'message' => $captionText
                    ]);
            }

            $payload = $response->json();
            $success = $response->successful() && (($payload['status'] ?? false) === true);
            $msgId = $payload['id'][0] ?? null;

            // Fonnte Lite package has "attachment": false — automatically fall back to plain text + QR URL
            if (!$success) {
                $fallbackText = $captionText;
                if (!str_contains($fallbackText, 'http://') && !str_contains($fallbackText, 'https://')) {
                    $fallbackText .= "\n\nQR Code E-Ticket: {$mediaUrl}";
                }

                $fallbackRes = Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $this->token])
                    ->post('https://api.fonnte.com/send', [
                        'target' => $cleanTo,
                        'message' => $fallbackText
                    ]);

                $fallbackPayload = $fallbackRes->json();
                $fallbackOk = $fallbackRes->successful() && (($fallbackPayload['status'] ?? false) === true);
                $fallbackMsgId = $fallbackPayload['id'][0] ?? null;

                $msgRecord->update([
                    'message_type' => $fallbackOk ? 'text' : 'media',
                    'body' => $fallbackOk ? $fallbackText : $msgRecord->body,
                    'external_message_id' => $fallbackMsgId ?: $msgId,
                    'status' => $fallbackOk ? 'SENT' : 'FAILED',
                    'payload' => [
                        'media_attempt' => $payload,
                        'text_fallback' => $fallbackPayload,
                    ],
                    'error_message' => $fallbackOk ? null : ($fallbackPayload['reason'] ?? ($payload['reason'] ?? 'API Error'))
                ]);

                if (!$fallbackOk) {
                    \App\Services\ItReportAndAlertService::sendIncidentAlert(
                        'whatsapp_media_delivery_failed',
                        'high',
                        'Pengiriman WhatsApp Media & Fallback Teks (Fonnte) Gagal',
                        [
                            'Provider' => 'Fonnte',
                            'Target' => $cleanTo,
                            'Booking ID' => $bookingId ?: '-',
                            'Alasan Media' => $payload['reason'] ?? '-',
                            'Alasan Fallback' => $fallbackPayload['reason'] ?? 'API Error',
                        ],
                        'fonnte_media_fail_' . ($fallbackPayload['reason'] ?? 'api')
                    );
                }

                return [
                    'success' => $fallbackOk,
                    'message_id' => $fallbackMsgId ?: $msgId,
                    'fallback_text' => $fallbackOk,
                    'payload' => $fallbackOk ? $fallbackPayload : $payload,
                ];
            }

            $msgRecord->update([
                'external_message_id' => $msgId,
                'status' => 'SENT',
                'payload' => $payload,
                'error_message' => null
            ]);

            return ['success' => true, 'message_id' => $msgId, 'payload' => $payload];
        } catch (\Exception $e) {
            Log::error("Fonnte API error: " . $e->getMessage());
            $msgRecord->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage()
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function sendDocument(string $to, string $documentUrl, string $fileName, ?int $bookingId = null): array
    {
        $cleanTo = $this->normalizeTarget($to);

        $msgRecord = WhatsAppMessage::create([
            'booking_id' => $bookingId,
            'provider' => 'fonnte',
            'direction' => 'OUTBOUND',
            'message_type' => 'document',
            'recipient' => $cleanTo,
            'body' => "Document: {$fileName} at {$documentUrl}",
            'status' => 'SENT',
            'sent_at' => Carbon::now()
        ]);

        if ($this->isMock) {
            Log::info("Fonnte WhatsApp API (MOCK) document to {$cleanTo}: {$fileName}");
            return ['success' => true, 'message_id' => 'mock_fn_' . uniqid()];
        }

        try {
            $localFile = $this->getLocalPath($documentUrl);

            if ($localFile) {
                $response = Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $this->token])
                    ->attach('file', file_get_contents($localFile), $fileName ?: basename($localFile))
                    ->post('https://api.fonnte.com/send', [
                        'target' => $cleanTo,
                        'message' => "E-Ticket PDF - MORE Hair Studio"
                    ]);
            } else {
                $response = Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $this->token])
                    ->post('https://api.fonnte.com/send', [
                        'target' => $cleanTo,
                        'url' => $documentUrl,
                        'filename' => $fileName,
                        'message' => "E-Ticket PDF - MORE Hair Studio"
                    ]);
            }

            $payload = $response->json();
            $success = $response->successful() && (($payload['status'] ?? false) === true);
            $msgId = $payload['id'][0] ?? null;

            // Fonnte Lite package has "attachment": false — fallback to text with document URL
            if (!$success) {
                $fallbackText = "E-Ticket PDF - MORE Hair Studio\nUnduh dokumen ({$fileName}): {$documentUrl}";
                $fallbackRes = Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $this->token])
                    ->post('https://api.fonnte.com/send', [
                        'target' => $cleanTo,
                        'message' => $fallbackText
                    ]);

                $fallbackPayload = $fallbackRes->json();
                $fallbackOk = $fallbackRes->successful() && (($fallbackPayload['status'] ?? false) === true);
                $fallbackMsgId = $fallbackPayload['id'][0] ?? null;

                $msgRecord->update([
                    'message_type' => $fallbackOk ? 'text' : 'document',
                    'body' => $fallbackOk ? $fallbackText : $msgRecord->body,
                    'external_message_id' => $fallbackMsgId ?: $msgId,
                    'status' => $fallbackOk ? 'SENT' : 'FAILED',
                    'payload' => [
                        'document_attempt' => $payload,
                        'text_fallback' => $fallbackPayload,
                    ],
                    'error_message' => $fallbackOk ? null : ($fallbackPayload['reason'] ?? ($payload['reason'] ?? 'API Error'))
                ]);

                if (!$fallbackOk) {
                    \App\Services\ItReportAndAlertService::sendIncidentAlert(
                        'whatsapp_media_delivery_failed',
                        'high',
                        'Pengiriman WhatsApp Media & Fallback Teks (Fonnte) Gagal',
                        [
                            'Provider' => 'Fonnte',
                            'Target' => $cleanTo,
                            'Booking ID' => $bookingId ?: '-',
                            'Alasan Media' => $payload['reason'] ?? '-',
                            'Alasan Fallback' => $fallbackPayload['reason'] ?? 'API Error',
                        ],
                        'fonnte_media_fail_' . ($fallbackPayload['reason'] ?? 'api')
                    );
                }

                return [
                    'success' => $fallbackOk,
                    'message_id' => $fallbackMsgId ?: $msgId,
                    'fallback_text' => $fallbackOk,
                    'payload' => $fallbackOk ? $fallbackPayload : $payload,
                ];
            }

            $msgRecord->update([
                'external_message_id' => $msgId,
                'status' => 'SENT',
                'payload' => $payload,
                'error_message' => null
            ]);

            return ['success' => true, 'message_id' => $msgId, 'payload' => $payload];
        } catch (\Exception $e) {
            Log::error("Fonnte API error: " . $e->getMessage());
            $msgRecord->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage()
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function sendImage(string $to, string $imageUrl, ?int $bookingId = null, ?string $caption = null): array
    {
        return $this->sendMedia($to, $imageUrl, 'image', $bookingId, $caption);
    }

    public function sendFile(string $to, string $fileUrl, ?int $bookingId = null): array
    {
        return $this->sendMedia($to, $fileUrl, 'file', $bookingId);
    }

    public function getStatus(string $messageId): string
    {
        if ($this->isMock) {
            return 'DELIVERED';
        }

        return 'SENT';
    }

    public function validateConfiguration(array $config): bool
    {
        if (empty($config['token'])) {
            return false;
        }

        if (!empty($config['mock'])) {
            return true;
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(15)
                ->withHeaders(['Authorization' => $config['token']])
                ->post('https://api.fonnte.com/device');

            return $response->successful() && $response->json('status') === true;
        } catch (\Exception $e) {
            return false;
        }
    }

    protected function getLocalPath(string $url): ?string
    {
        $parsed = parse_url($url);
        $path = $parsed['path'] ?? '';

        if (str_starts_with($path, '/storage/')) {
            $rel = substr($path, 9);
            $storagePath = storage_path('app/public/' . $rel);
            if (file_exists($storagePath)) {
                return $storagePath;
            }
            $localPath = public_path($path);
            if (file_exists($localPath)) {
                return $localPath;
            }
        }

        $directPath = public_path(ltrim($path, '/'));
        if (file_exists($directPath)) {
            return $directPath;
        }

        return null;
    }
}
