<?php

namespace App\Domains\Booking\Services;

use App\Domains\Booking\Models\Booking;
use App\Domains\Customer\Services\PhoneNormalizer;
use App\Domains\System\Services\CommunicationService;
use App\Domains\WhatsApp\Models\WhatsAppMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingLifecycleWaService
{
    public const STAGE_TICKET = 'ticket';
    public const STAGE_CONFIRM = 'confirm';
    public const STAGE_THANKS = 'thanks';

    public const TEMPLATE_TICKET = 'wa_stage_ticket';
    public const TEMPLATE_CONFIRM = 'wa_stage_confirm';
    public const TEMPLATE_THANKS = 'wa_stage_thanks';

    public const DEFAULT_GOOGLE_REVIEW_URL = 'https://search.google.com/local/writereview?placeid=ChIJF7KrIrnnaC4RuO5ePlOuOaE';

    /**
     * Resolve configurable Google Review URL from settings table with official Place ID fallback.
     */
    public static function getGoogleReviewUrl(?Booking $booking = null): string
    {
        try {
            $settingVal = DB::table('settings')->where('key', 'google_review_url')->value('value');
            if (!empty($settingVal) && filter_var(trim($settingVal), FILTER_VALIDATE_URL)) {
                return trim($settingVal);
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return self::DEFAULT_GOOGLE_REVIEW_URL;
    }

    /**
     * Branded short link (e.g. https://defineyoumore.com/googlereview) that redirects to official Google Review.
     */
    public static function getShortGoogleReviewUrl(): string
    {
        return url('/googlereview');
    }

    /**
     * Automated T-20 minute pre-check-in WhatsApp confirmation dispatcher.
     * Runs every minute via Laravel Scheduler (`bookings:send-checkin-reminders`).
     * Idempotent: never sends duplicate confirmation messages for the same booking.
     */
    public static function dispatchUpcomingCheckinReminders(int $windowMinutes = 20): array
    {
        $summary = [
            'checked' => 0,
            'sent' => 0,
            'skipped' => 0,
            'failed' => 0,
            'booking_codes' => [],
        ];

        if (!CommunicationService::isWhatsAppEnabled()) {
            return $summary;
        }

        $now = Carbon::now();
        $today = Carbon::today();

        $bookings = Booking::whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_date', $today)
            ->whereNull('checked_in_at')
            ->with(['customer', 'outlet', 'stylist', 'items.service', 'ticket'])
            ->get();

        foreach ($bookings as $booking) {
            $summary['checked']++;
            $firstItem = $booking->items->first();
            if (!$firstItem || empty($firstItem->start_time) || empty($booking->customer?->phone)) {
                $summary['skipped']++;
                continue;
            }

            try {
                $sessionStart = Carbon::parse($booking->booking_date->toDateString() . ' ' . $firstItem->start_time);
            } catch (\Throwable $e) {
                $summary['skipped']++;
                continue;
            }

            // Positive minutes remaining until scheduled check-in time
            $diffMinutes = $now->diffInMinutes($sessionStart, false);
            if ($diffMinutes <= 0 || $diffMinutes > $windowMinutes) {
                $summary['skipped']++;
                continue;
            }

            // Anti-duplicate guard: skip if confirmation/reminder WA was already sent successfully
            $alreadySent = WhatsAppMessage::where('booking_id', $booking->id)
                ->whereIn('template_name', [self::TEMPLATE_CONFIRM, 'booking_confirmation', 'booking_check_in_reminder'])
                ->whereIn('status', ['SENT', 'DELIVERED', 'READ'])
                ->exists();

            if ($alreadySent) {
                $summary['skipped']++;
                continue;
            }

            $res = self::sendStage($booking, self::STAGE_CONFIRM, [
                'is_reminder_20m' => true,
                'minutes_left' => max(1, (int) ceil($diffMinutes)),
            ]);

            if ($res['success'] ?? false) {
                $summary['sent']++;
                $summary['booking_codes'][] = $booking->booking_code;
            } else {
                $summary['failed']++;
            }
        }

        return $summary;
    }

    /**
     * Evaluate the 3 mandatory Customer WhatsApp stages + timeline milestones for a booking.
     */
    public static function analyzeBooking(Booking $booking): array
    {
        $customerPhone = $booking->customer?->phone
            ? PhoneNormalizer::normalize($booking->customer->phone)
            : null;

        $stylistPhone = null;
        $rawStylistPhone = $booking->stylist?->phone ?: ($booking->stylist?->user?->phone ?? null);
        if ($rawStylistPhone) {
            $stylistPhone = PhoneNormalizer::normalize($rawStylistPhone);
        }

        $messages = $booking->relationLoaded('whatsappMessages')
            ? $booking->whatsappMessages->sortByDesc('id')
            : $booking->whatsappMessages()->orderByDesc('id')->get();

        // Filter messages intended for the customer (exclude stylist-only messages when phones differ)
        $customerMessages = $messages->filter(function ($m) use ($customerPhone, $stylistPhone) {
            $body = (string) ($m->body ?? '');
            $tpl = (string) ($m->template_name ?? '');

            if ($tpl === 'stylist_new_booking'
                || str_contains($body, 'PEMBERITAHUAN RESERVASI KLIEN BARU')
                || str_contains($body, 'SESI WALK-IN BARU')
                || str_contains($body, 'PELANGGAN TIBA DI STUDIO')
                || str_contains($body, 'Anda memiliki reservasi baru:')
                || str_contains($body, 'kamu memiliki reservasi baru:')
                || str_contains($body, 'Anda mendapatkan jadwal klien baru')
                || str_contains($body, 'kamu mendapatkan jadwal klien baru')) {
                return false;
            }

            if ($customerPhone && $stylistPhone && $customerPhone !== $stylistPhone) {
                $rec = preg_replace('/[^0-9]/', '', (string) $m->recipient);
                if ($rec === $stylistPhone) {
                    return false;
                }
            }

            return true;
        });

        $ticketMsg = $customerMessages->first(function ($m) {
            $tpl = (string) ($m->template_name ?? '');
            $body = (string) ($m->body ?? '');
            return in_array($tpl, [self::TEMPLATE_TICKET, 'customer_booking_confirmed'], true)
                || $m->message_type === 'media'
                || stripos($body, 'E-TICKET') !== false
                || stripos($body, 'Tiket masuk:') !== false
                || stripos($body, 'booking/ticket/') !== false;
        });

        $confirmMsg = $customerMessages->first(function ($m) {
            $tpl = (string) ($m->template_name ?? '');
            $body = (string) ($m->body ?? '');
            return in_array($tpl, [self::TEMPLATE_CONFIRM, 'booking_confirmation', 'booking_check_in_reminder'], true)
                || stripos($body, 'KONFIRMASI KEHADIRAN') !== false
                || stripos($body, 'KONFIRMASI JADWAL') !== false
                || stripos($body, 'KONFIRMASI RESERVASI') !== false
                || stripos($body, 'sesi reservasi Anda di') !== false
                || stripos($body, 'sesi reservasi kamu di') !== false;
        });

        $thanksMsg = $customerMessages->first(function ($m) {
            $tpl = (string) ($m->template_name ?? '');
            $body = (string) ($m->body ?? '');
            return in_array($tpl, [self::TEMPLATE_THANKS, 'booking_completed', 'booking_thank_you'], true)
                || stripos($body, 'TERIMA KASIH') !== false
                || stripos($body, 'Terima kasih telah berkunjung') !== false
                || stripos($body, 'Terima kasih sudah mempercayakan') !== false;
        });

        $emailLogs = $booking->relationLoaded('emailLogs')
            ? $booking->emailLogs->sortByDesc('id')
            : $booking->emailLogs()->orderByDesc('id')->get();
        $latestEmail = $emailLogs->first();

        return [
            'wa' => [
                'ticket' => self::formatStageResult($ticketMsg, 'Chat Tiket'),
                'confirm' => self::formatStageResult($confirmMsg, 'Chat Konfirmasi'),
                'thanks' => self::formatStageResult($thanksMsg, 'Chat Terima Kasih'),
            ],
            'email' => [
                'sent' => $latestEmail && strtoupper((string) $latestEmail->status) === 'SENT',
                'status' => $latestEmail ? strtoupper((string) $latestEmail->status) : 'PENDING',
                'at' => $latestEmail?->created_at,
                'recipient' => $latestEmail?->recipient ?? $booking->customer?->email,
                'error' => $latestEmail?->error_message,
            ],
            'timeline' => self::extractTimeline($booking),
        ];
    }

    protected static function formatStageResult(?WhatsAppMessage $msg, string $label): array
    {
        if (!$msg) {
            return [
                'label' => $label,
                'state' => 'pending',
                'sent' => false,
                'at' => null,
                'at_formatted' => null,
                'provider' => null,
                'error' => null,
                'message_id' => null,
            ];
        }

        $statusUpper = strtoupper((string) $msg->status);
        $isSent = in_array($statusUpper, ['SENT', 'DELIVERED', 'READ'], true);
        $timestamp = $msg->sent_at ?? $msg->created_at;

        return [
            'label' => $label,
            'state' => $isSent ? 'sent' : 'failed',
            'sent' => $isSent,
            'at' => $timestamp,
            'at_formatted' => $timestamp ? $timestamp->format('d/m H:i') : null,
            'provider' => $msg->provider,
            'error' => $msg->error_message,
            'message_id' => $msg->id,
        ];
    }

    /**
     * Resolve exact end-to-end timestamps from Booking columns + BookingStatusHistory.
     */
    public static function extractTimeline(Booking $booking): array
    {
        $histories = $booking->relationLoaded('statusHistories')
            ? $booking->statusHistories->sortBy('created_at')
            : $booking->statusHistories()->orderBy('created_at')->get();

        $orderedAt = $booking->created_at;
        $confirmedHistory = $histories->firstWhere('status', 'confirmed');
        $checkedInHistory = $histories->firstWhere('status', 'checked_in');
        $completedHistory = $histories->where('status', 'completed')->last();
        $cancelledHistory = $histories->where('status', 'cancelled')->last();
        $expiredHistory = $histories->where('status', 'expired')->last();

        $checkedInAt = $booking->checked_in_at ?: $checkedInHistory?->created_at;
        $completedAt = null;
        if ($booking->status === 'completed') {
            $completedAt = $completedHistory?->created_at ?: $booking->service_end_at ?: $booking->updated_at;
        } elseif ($completedHistory) {
            $completedAt = $completedHistory->created_at;
        }

        $actualDuration = null;
        if ($checkedInAt && $completedAt) {
            $diff = Carbon::parse($checkedInAt)->diffInMinutes(Carbon::parse($completedAt), false);
            if ($diff >= 0 && $diff <= 1440) {
                $actualDuration = max(1, (int) $diff);
            }
        }
        if ($actualDuration === null && $booking->service_duration_minutes) {
            $actualDuration = (int) $booking->service_duration_minutes;
        }

        $firstItem = $booking->items->first();
        $slotStart = $firstItem && !empty($firstItem->start_time) ? substr($firstItem->start_time, 0, 5) : null;
        $slotEnd = $firstItem && !empty($firstItem->end_time) ? substr($firstItem->end_time, 0, 5) : null;

        return [
            'ordered_at' => $orderedAt,
            'slot_date' => $booking->booking_date,
            'slot_start' => $slotStart,
            'slot_end' => $slotEnd,
            'confirmed_at' => $confirmedHistory?->created_at,
            'checked_in_at' => $checkedInAt ? Carbon::parse($checkedInAt) : null,
            'completed_at' => $completedAt ? Carbon::parse($completedAt) : null,
            'cancelled_at' => $cancelledHistory?->created_at,
            'expired_at' => $expiredHistory?->created_at,
            'duration_minutes' => $actualDuration,
            'estimated_end_at' => $booking->service_end_at,
        ];
    }

    /**
     * Send one of the 3 customer WhatsApp stages ('ticket', 'confirm', 'thanks') and tag the log.
     */
    public static function sendStage(Booking $booking, string $stage, array $options = []): array
    {
        $booking->loadMissing(['customer', 'outlet', 'stylist', 'items.service', 'ticket']);

        if (!CommunicationService::isWhatsAppEnabled()) {
            return ['success' => false, 'message' => 'Saluran WhatsApp sedang dinonaktifkan di pengaturan sistem.'];
        }

        if (empty($booking->customer?->phone)) {
            return ['success' => false, 'message' => 'Nomor WhatsApp pelanggan tidak tersedia pada order ini.'];
        }

        $phone = PhoneNormalizer::normalize($booking->customer->phone);
        $customerName = $booking->customer->name ?? 'Pelanggan';
        $outletName = $booking->outlet?->name ?? 'MORE Hair Studio';
        $stylistName = $booking->stylist?->name ?? 'Hair Artist MORE';
        $bookingDate = $booking->booking_date ? $booking->booking_date->format('d M Y') : '-';
        $items = $booking->items;
        $firstItem = $items->first();
        $startTime = $firstItem && !empty($firstItem->start_time) ? substr($firstItem->start_time, 0, 5) : 'Sesuai Jadwal';
        $endTime = $firstItem && !empty($firstItem->end_time) ? substr($firstItem->end_time, 0, 5) : null;
        $timeRange = $endTime ? "{$startTime} - {$endTime} WIB" : "{$startTime} WIB";
        $serviceNames = $items->map(fn($i) => $i->service?->name)->filter()->implode(', ') ?: 'Layanan MORE Hair Studio';
        $priceText = 'Rp ' . number_format((int) ($booking->net_amount ?? $booking->total_amount ?? 0), 0, ',', '.');
        $ticketUrl = url("/booking/ticket/{$booking->booking_code}");

        $beforeLatestId = (int) (WhatsAppMessage::where('booking_id', $booking->id)->max('id') ?? 0);

        try {
            if ($stage === self::STAGE_TICKET) {
                $ticket = TicketGeneratorService::generateForBooking($booking);
                $passcode = $ticket->passcode ?? '-';
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($booking->booking_code);

                $caption = "*E-TICKET & QR RESERVASI — MORE HAIR STUDIO*\n\n"
                    . "Halo *{$customerName}*,\n"
                    . "Berikut adalah E-Ticket & detail reservasi kamu:\n\n"
                    . "• *Kode Booking*: {$booking->booking_code}\n"
                    . "• *Passcode*: {$passcode}\n"
                    . "• *Cabang Studio*: {$outletName}\n"
                    . "• *Layanan*: {$serviceNames}\n"
                    . "• *Hair Stylist*: {$stylistName}\n"
                    . "• *Tanggal*: {$bookingDate}\n"
                    . "• *Jam Sesi*: {$timeRange}\n"
                    . "• *Total Biaya*: {$priceText}\n"
                    . "• *E-Ticket Digital*: {$ticketUrl}\n\n"
                    . "Mohon hadir tepat waktu sesuai jadwal dan tunjukkan E-Ticket/QR ini saat check-in di studio.";

                $res = CommunicationService::sendWhatsAppImage($phone, $qrUrl, $booking->id, $caption);
                self::tagLatestMessages($booking->id, $beforeLatestId, self::TEMPLATE_TICKET);

                return [
                    'success' => (bool) ($res['success'] ?? false),
                    'stage' => self::STAGE_TICKET,
                    'message' => ($res['success'] ?? false)
                        ? "Chat 1 (E-Ticket) berhasil dikirim ke {$phone}."
                        : ('Gagal kirim Chat Tiket: ' . ($res['error'] ?? ($res['payload']['reason'] ?? 'Gateway error'))),
                    'sent_at' => now()->format('d/m H:i'),
                ];
            }

            if ($stage === self::STAGE_CONFIRM) {
                $isReminder20m = (bool) ($options['is_reminder_20m'] ?? false);
                $minutesLeft = (int) ($options['minutes_left'] ?? 20);

                if ($isReminder20m) {
                    $msg = "*PENGINGAT & KONFIRMASI KEHADIRAN — MORE HAIR STUDIO*\n\n"
                        . "Halo *{$customerName}*,\n"
                        . "Sesi grooming kamu di *{$outletName}* akan dimulai sekitar *{$minutesLeft} menit lagi*! Kursi dan Hair Artist kamu sudah kami siapkan:\n\n"
                        . "• *Kode Booking*: {$booking->booking_code}\n"
                        . "• *Layanan*: {$serviceNames}\n"
                        . "• *Hair Artist*: {$stylistName}\n"
                        . "• *Jadwal Sesi*: {$bookingDate} • {$timeRange}\n"
                        . "• *E-Ticket Check-In*: {$ticketUrl}\n\n"
                        . "Apakah kamu sudah dalam perjalanan menuju studio? Mohon balas pesan ini untuk konfirmasi kehadiran agar slot kamu tetap kami jaga.\n\n"
                        . "Sampai jumpa sebentar lagi di *MORE Hair Studio*!";
                } else {
                    $msg = "*KONFIRMASI KEHADIRAN & JADWAL — MORE HAIR STUDIO*\n\n"
                        . "Halo *{$customerName}*,\n"
                        . "Kami ingin mengonfirmasi jadwal sesi kamu di *{$outletName}* agar kursi dan Hair Artist kamu siap tepat waktu:\n\n"
                        . "• *Kode Booking*: {$booking->booking_code}\n"
                        . "• *Layanan*: {$serviceNames}\n"
                        . "• *Hair Artist*: {$stylistName}\n"
                        . "• *Tanggal & Jam*: {$bookingDate} • {$timeRange}\n"
                        . "• *E-Ticket Check-In*: {$ticketUrl}\n\n"
                        . "Apakah kamu dapat hadir sesuai jadwal di atas? Mohon konfirmasi dengan membalas pesan ini dan hadir tepat waktu sesuai jadwal sesi. Sampai jumpa di studio!";
                }

                $res = CommunicationService::sendWhatsApp($phone, $msg, $booking->id);
                self::tagLatestMessages($booking->id, $beforeLatestId, self::TEMPLATE_CONFIRM);

                return [
                    'success' => (bool) ($res['success'] ?? false),
                    'stage' => self::STAGE_CONFIRM,
                    'message' => ($res['success'] ?? false)
                        ? "Chat 2 (Konfirmasi Kehadiran) berhasil dikirim ke {$phone}."
                        : ('Gagal kirim Chat Konfirmasi: ' . ($res['error'] ?? ($res['payload']['reason'] ?? 'Gateway error'))),
                    'sent_at' => now()->format('d/m H:i'),
                ];
            }

            if ($stage === self::STAGE_THANKS) {
                $googleReviewUrl = self::getShortGoogleReviewUrl();
                $webReviewUrl = url('/review/' . ($booking->booking_code ?: $booking->booking_token));
                $repeatBookingUrl = url('/booking');

                $msg = "*TERIMA KASIH TELAH MEMPERCAYAKAN PERSONA KAMU BERSAMA MORE!*\n\n"
                    . "Halo *{$customerName}*,\n"
                    . "Terima kasih banyak sudah mempercayakan gaya rambut kamu di *{$outletName}* bersama Hair Artist *{$stylistName}* untuk layanan *{$serviceNames}*.\n\n"
                    . "Kami harap hasil potongan & pengalaman sesi hari ini bikin kamu tampil makin maksimal!\n\n"
                    . "*1. Berkenan dukung MORE? Review kami dengan Bintang 5 di Google Review:*\n"
                    . "Masukan singkat kamu sangat berarti agar kami terus menjadi barbershop terbaik untuk kamu:\n"
                    . "{$googleReviewUrl}\n\n"
                    . "*2. Juga sampaikan Testimoni & Kepuasan kamu (Tampil Langsung di Web MORE):*\n"
                    . "Bagikan kesan & penilaian kamu selama dilayani oleh *{$stylistName}* di sini:\n"
                    . "{$webReviewUrl}\n\n"
                    . "*Jadikan persona dan gaya rambut kamu selalu fresh dan on point!*\n"
                    . "Kami tunggu kunjungan kamu berikutnya dalam *3–4 minggu ke depan*. Reservasi ulang bebas antre cukup 30 detik di:\n"
                    . "{$repeatBookingUrl}\n\n"
                    . "Sampai jumpa kembali di *MORE Hair Studio* — *Define You More!*";

                $res = CommunicationService::sendWhatsApp($phone, $msg, $booking->id);
                self::tagLatestMessages($booking->id, $beforeLatestId, self::TEMPLATE_THANKS);

                return [
                    'success' => (bool) ($res['success'] ?? false),
                    'stage' => self::STAGE_THANKS,
                    'message' => ($res['success'] ?? false)
                        ? "Chat 3 (Terima Kasih + Link Review & Repeat Order) berhasil dikirim ke {$phone}."
                        : ('Gagal kirim Chat Terima Kasih: ' . ($res['error'] ?? ($res['payload']['reason'] ?? 'Gateway error'))),
                    'sent_at' => now()->format('d/m H:i'),
                ];
            }

            return ['success' => false, 'message' => 'Tahap chat WhatsApp tidak dikenali.'];
        } catch (\Throwable $e) {
            Log::error("BookingLifecycleWaService failed ({$stage}) for booking #{$booking->id}: " . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kendala saat mengirim WA: ' . $e->getMessage()];
        }
    }

    protected static function tagLatestMessages(int $bookingId, int $afterId, string $templateTag): void
    {
        WhatsAppMessage::where('booking_id', $bookingId)
            ->where('id', '>', $afterId)
            ->update(['template_name' => $templateTag]);
    }
}
