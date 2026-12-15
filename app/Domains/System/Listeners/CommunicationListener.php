<?php

namespace App\Domains\System\Listeners;

use App\Domains\Booking\Events\BookingCreated;
use App\Domains\Booking\Events\BookingConfirmed;
use App\Domains\Booking\Events\BookingCancelled;
use App\Domains\Booking\Events\BookingRescheduled;
use App\Domains\Booking\Events\BookingCheckedIn;
use App\Domains\Booking\Events\BookingExpired;
use App\Domains\Booking\Events\BookingCompleted;

use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Services\TicketGeneratorService;
use App\Domains\System\Services\CommunicationService;
use App\Domains\WhatsApp\Models\WhatsAppTemplate;
use App\Domains\Customer\Services\PhoneNormalizer;
use App\Domains\Stylist\Models\Stylist;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommunicationListener
{
    public function handleBookingCreated(BookingCreated $event): void
    {
        $booking = $event->booking;

        // Generate digital ticket (idempotent PDF & QR) so it is ready
        $ticket = TicketGeneratorService::generateForBooking($booking);

        $this->processAutomations('BOOKING_CREATED', $booking, $ticket);

        // 1. Always notify Hair Stylist / Capster via WhatsApp (unless already handled by WA automation) AND Email
        $hasStylistAutomation = DB::table('whatsapp_automations')
            ->where('event_type', 'BOOKING_CREATED')
            ->where('recipient', 'stylist')
            ->where('is_active', true)
            ->exists();

        $this->notifyStylist($booking, 'created', !$hasStylistAutomation, true);

        // 2. Always deliver Customer WhatsApp E-Ticket QR + full details (unless handled by customer QR automation)
        $hasQrAutomation = DB::table('whatsapp_automations')
            ->where('event_type', 'BOOKING_CREATED')
            ->where('recipient', '!=', 'stylist')
            ->where('is_active', true)
            ->where('include_qr', true)
            ->exists();

        if (!$hasQrAutomation) {
            $this->sendCustomerWhatsAppTicket($booking, $ticket, false);
        }

        // 3. Always deliver Customer Email E-Ticket QR + PDF immediately on booking creation
        $this->sendTicketEmail($booking, $ticket, false);
    }

    public function handleBookingConfirmed(BookingConfirmed $event): void
    {
        $booking = $event->booking;

        // 1. Generate digital ticket (idempotent PDF & QR)
        $ticket = TicketGeneratorService::generateForBooking($booking);

        // 2. Trigger automations for BOOKING_CONFIRMED
        $this->processAutomations('BOOKING_CONFIRMED', $booking, $ticket);

        // 3. Notify Hair Stylist / Capster via WhatsApp & Email
        $hasStylistAutomation = DB::table('whatsapp_automations')
            ->where('event_type', 'BOOKING_CONFIRMED')
            ->where('recipient', 'stylist')
            ->where('is_active', true)
            ->exists();

        $this->notifyStylist($booking, 'confirmed', !$hasStylistAutomation, true);

        // 4. Deliver Customer WhatsApp E-Ticket QR + full details
        $hasQrAutomation = DB::table('whatsapp_automations')
            ->where('event_type', 'BOOKING_CONFIRMED')
            ->where('recipient', '!=', 'stylist')
            ->where('is_active', true)
            ->where('include_qr', true)
            ->exists();

        if (!$hasQrAutomation) {
            $this->sendCustomerWhatsAppTicket($booking, $ticket, true);
        }

        // 5. Deliver Customer Email E-Ticket QR + PDF on confirmation
        $this->sendTicketEmail($booking, $ticket, true);
    }

    /**
     * Send complete Customer E-Ticket QR Code + full booking details via WhatsApp (with text fallback).
     */
    protected function sendCustomerWhatsAppTicket(Booking $booking, $ticket, bool $isConfirmed = false): void
    {
        try {
            if (!CommunicationService::isWhatsAppEnabled() || empty($booking->customer?->phone)) {
                return;
            }

            $phone = PhoneNormalizer::normalize($booking->customer->phone);
            $customerName = $booking->customer->name ?? 'Pelanggan';
            $bookingDate = $booking->booking_date ? $booking->booking_date->format('d M Y') : '-';
            $items = $booking->items()->with('service')->get();
            $firstItem = $items->first();
            $startTime = $firstItem && !empty($firstItem->start_time) ? substr($firstItem->start_time, 0, 5) : 'Sesuai Jadwal';
            $endTime = $firstItem && !empty($firstItem->end_time) ? substr($firstItem->end_time, 0, 5) : null;
            $timeRange = $endTime ? "{$startTime} - {$endTime} WIB" : "{$startTime} WIB";
            $serviceNames = $items->map(fn($i) => $i->service?->name)->filter()->implode(', ') ?: 'Layanan MORE Hair Studio';
            $outletName = $booking->outlet?->name ?? 'MORE Hair Studio';
            $stylistName = $booking->stylist?->name ?? 'Stylist Tersedia';
            $priceText = 'Rp ' . number_format((int) ($booking->net_amount ?? $booking->total_amount ?? 0), 0, ',', '.');
            $passcode = $ticket->passcode ?? '-';
            $ticketUrl = url("/booking/ticket/{$booking->booking_code}");
            $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($booking->booking_code);

            $header = $isConfirmed
                ? "*KONFIRMASI E-TICKET & QR RESERVASI — MORE HAIR STUDIO*"
                : "*E-TICKET & QR RESERVASI — MORE HAIR STUDIO*";

            $caption = "{$header}\n\n"
                . "Halo *{$customerName}*,\n"
                . ($isConfirmed
                    ? "Reservasi Anda telah terkonfirmasi. Berikut detail E-Ticket & QR Code check-in Anda:\n\n"
                    : "Terima kasih telah melakukan reservasi. Berikut detail E-Ticket & QR Code check-in Anda:\n\n")
                . "• *Kode Booking*: {$booking->booking_code}\n"
                . "• *Passcode*: {$passcode}\n"
                . "• *Cabang Studio*: {$outletName}\n"
                . "• *Layanan*: {$serviceNames}\n"
                . "• *Hair Stylist*: {$stylistName}\n"
                . "• *Tanggal*: {$bookingDate}\n"
                . "• *Jam Sesi*: {$timeRange}\n"
                . "• *Total Biaya*: {$priceText}\n"
                . "• *E-Ticket Digital*: {$ticketUrl}\n\n"
                . "Mohon hadir tepat waktu sesuai jadwal sesi dan tunjukkan QR Code ini saat check-in di studio.";

            $imgRes = CommunicationService::sendWhatsAppImage($phone, $qrUrl, $booking->id, $caption);
            if (!($imgRes['success'] ?? false)) {
                CommunicationService::sendWhatsApp($phone, $caption . "\n\nQR Code: {$qrUrl}", $booking->id);
            }
        } catch (\Throwable $e) {
            Log::error("Failed sending customer WhatsApp ticket for {$booking->booking_code}: " . $e->getMessage());
        }
    }

    /**
     * Send E-Ticket QR HTML email with optional PDF attachment.
     */
    protected function sendTicketEmail(Booking $booking, $ticket, bool $isConfirmed = false): void
    {
        if (!CommunicationService::isEmailEnabled() || empty($booking->customer?->email)) {
            return;
        }

        $bookingDate = $booking->booking_date ? $booking->booking_date->format('d M Y') : '-';
        $firstItem = $booking->items()->with('service')->first();
        $bookingTime = $firstItem && !empty($firstItem->start_time) ? substr($firstItem->start_time, 0, 5) . ' WIB' : 'Sesuai Jadwal';
        $serviceName = $firstItem?->service?->name ?? 'Layanan MORE Hair Studio';

        $subject = $isConfirmed
            ? "Konfirmasi Tiket & QR Reservasi {$booking->booking_code} - MORE Hair Studio"
            : "E-Ticket & QR Reservasi {$booking->booking_code} - MORE Hair Studio";

        $introText = $isConfirmed
            ? "Pemesanan reservasi Anda telah berhasil dikonfirmasi. Berikut adalah E-Ticket & QR Code resmi Anda:"
            : "Terima kasih telah melakukan reservasi di MORE Hair Studio. Berikut adalah E-Ticket & QR Code reservasi Anda:";

        $qrUrl = !empty($ticket->qr_code_path)
            ? asset($ticket->qr_code_path)
            : "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($booking->booking_code);
        if (str_contains($qrUrl, '127.0.0.1') || str_contains($qrUrl, 'localhost')) {
            $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($booking->booking_code);
        }
        $ticketUrl = url("/booking/ticket/{$booking->booking_code}");

        $emailBody = "
            <div style='font-family: Arial, sans-serif; padding: 25px; color: #222; max-width: 580px; margin: 0 auto; border: 1px solid #eaeaea; border-radius: 16px; background: #ffffff;'>
                <div style='text-align: center; margin-bottom: 20px;'>
                    <img src='https://defineyoumore.com/logo/logo.png' alt='MORE Hair Studio' style='height: 38px; margin: 0 auto 8px auto; display: block;' />
                    <p style='color: #888; font-size: 11px; text-transform: uppercase; margin-top: 4px;'>Urban Barbershop & Creative Ecosystem</p>
                </div>

                <p>Halo <strong>{$booking->customer->name}</strong>,</p>
                <p>{$introText}</p>

                <div style='text-align: center; margin: 25px 0; padding: 20px; background-color: #fafaf9; border-radius: 12px; border: 1px solid #ebebeb;'>
                    <img src='{$qrUrl}' alt='QR Code {$booking->booking_code}' style='width: 180px; height: 180px; display: inline-block; margin-bottom: 12px;' />
                    <div style='font-family: monospace; font-size: 18px; font-weight: bold; color: #111; letter-spacing: 1px;'>{$booking->booking_code}</div>
                </div>

                <table style='width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 13px;'>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Studio Lounge:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . ($booking->outlet->name ?? '-') . "</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Layanan:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>{$serviceName}</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Tanggal & Waktu:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>{$bookingDate} &bull; {$bookingTime}</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Hair Artist:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . ($booking->stylist->name ?? '-') . "</td></tr>
                </table>

                <div style='text-align: center; margin: 25px 0;'>
                    <a href='{$ticketUrl}' style='display: inline-block; padding: 12px 24px; background-color: #c9512d; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 12px; text-transform: uppercase; border-radius: 8px;'>Lihat E-Ticket Digital</a>
                </div>

                <p style='font-size: 11px; color: #999; text-align: center; margin-top: 20px; border-top: 1px solid #f0f0f0; padding-top: 15px;'>Tunjukkan QR Code ini di scanner tablet studio MORE atau sebutkan Kode Booking saat kedatangan.</p>
            </div>
        ";

        $attachPath = null;
        if (!empty($ticket->pdf_path)) {
            $checkPath = public_path($ticket->pdf_path);
            if (file_exists($checkPath)) {
                $attachPath = $checkPath;
            } else {
                $altPath = storage_path('app/public/' . str_replace('/storage/', '', $ticket->pdf_path));
                if (file_exists($altPath)) {
                    $attachPath = $altPath;
                }
            }
        }

        CommunicationService::sendEmail(
            $booking->customer->email,
            $subject,
            $emailBody,
            $attachPath,
            "Ticket-{$booking->booking_code}.pdf",
            $booking->id,
            $booking->customer_id
        );
    }

    public function handleBookingCancelled(BookingCancelled $event): void
    {
        $this->processAutomations('BOOKING_CANCELLED', $event->booking);
    }

    public function handleBookingRescheduled(BookingRescheduled $event): void
    {
        $this->processAutomations('BOOKING_RESCHEDULED', $event->booking);
    }

    public function handleBookingCheckedIn(BookingCheckedIn $event): void
    {
        $this->processAutomations('BOOKING_CHECKED_IN', $event->booking);
        $this->notifyStylist($event->booking, 'checked_in');
    }

    public function handleBookingExpired(BookingExpired $event): void
    {
        $this->processAutomations('BOOKING_EXPIRED', $event->booking);
    }

    public function handleBookingCompleted(BookingCompleted $event): void
    {
        $booking = $event->booking;
        $this->processAutomations('BOOKING_COMPLETED', $booking);

        // Only auto-send Stage 3 (Thank-You + Google Review + Web Testimonial + Repeat Order)
        // when the booking was actually checked-in / completed and not yet sent
        $hasThanksAutomation = DB::table('whatsapp_automations')
            ->where('event_type', 'BOOKING_COMPLETED')
            ->where('recipient', '!=', 'stylist')
            ->where('is_active', true)
            ->exists();

        if (!$hasThanksAutomation) {
            $alreadySentThanks = \App\Domains\WhatsApp\Models\WhatsAppMessage::where('booking_id', $booking->id)
                ->where('template_name', \App\Domains\Booking\Services\BookingLifecycleWaService::TEMPLATE_THANKS)
                ->whereIn('status', ['SENT', 'DELIVERED', 'READ'])
                ->exists();

            if (!$alreadySentThanks) {
                \App\Domains\Booking\Services\BookingLifecycleWaService::sendStage(
                    $booking,
                    \App\Domains\Booking\Services\BookingLifecycleWaService::STAGE_THANKS
                );
            }
        }
    }

    /**
     * Notify Hair Stylist / Capster via BOTH WhatsApp and Email on booking events.
     */
    protected function notifyStylist(Booking $booking, string $action = 'created', bool $sendWhatsApp = true, bool $sendEmail = true): void
    {
        try {
            $stylist = $booking->stylist ?: Stylist::with('user')->find($booking->stylist_id);
            if (!$stylist) {
                return;
            }

            $customerName = $booking->customer?->name ?? 'Tamu';
            $customerPhone = $booking->customer?->phone ?? '-';
            $outletName = $booking->outlet?->name ?? 'MORE Hair Studio';
            $bookingDate = $booking->booking_date ? $booking->booking_date->format('d M Y') : \Carbon\Carbon::today()->format('d M Y');
            $items = $booking->items()->with('service')->get();
            $firstItem = $items->first();
            $startTime = $firstItem && !empty($firstItem->start_time) ? substr($firstItem->start_time, 0, 5) : 'Sesuai Jadwal';
            $endTime = $firstItem && !empty($firstItem->end_time) ? substr($firstItem->end_time, 0, 5) : null;
            $timeRange = $endTime ? "{$startTime} - {$endTime} WIB" : "{$startTime} WIB";
            $serviceNames = $items->map(fn($i) => $i->service?->name)->filter()->implode(', ') ?: 'Layanan MORE Hair Studio';
            $notes = trim((string) ($booking->notes ?? ''));
            $isWalkIn = $booking->source === 'walk_in';
            $sourceLabel = $isWalkIn ? 'Datang Langsung (Walk-In)' : 'Reservasi Online';

            // 1. WhatsApp Notification to Capster / Stylist
            if ($sendWhatsApp && CommunicationService::isWhatsAppEnabled()) {
                $rawPhone = $stylist->phone ?: ($stylist->user?->phone ?? null);
                if ($rawPhone) {
                    $phone = PhoneNormalizer::normalize($rawPhone);
                    if ($action === 'checked_in') {
                        $title = '*PELANGGAN TIBA DI STUDIO (CHECK-IN)*';
                        $intro = "Halo *{$stylist->name}*, klien Anda telah hadir dan check-in di studio:";
                        $closing = 'Pelanggan menunggu di lounge, mohon segera persiapkan kursi dan peralatan Anda.';
                    } elseif ($action === 'confirmed') {
                        $title = '*RESERVASI KLIEN TERKONFIRMASI*';
                        $intro = "Halo *{$stylist->name}*, jadwal klien berikut telah terkonfirmasi:";
                        $closing = 'Mohon pastikan persiapan sesi sesuai jadwal di atas.';
                    } else {
                        $title = $isWalkIn ? '*SESI WALK-IN BARU*' : '*PEMBERITAHUAN RESERVASI KLIEN BARU*';
                        $intro = "Halo *{$stylist->name}*, Anda mendapatkan jadwal klien baru:";
                        $closing = 'Mohon periksa jadwal Anda dan persiapkan pelayanan terbaik.';
                    }

                    $msg = "{$title}\n\n{$intro}\n\n"
                        . "• *Kode Booking*: {$booking->booking_code}\n"
                        . "• *Nama Klien*: {$customerName}\n"
                        . "• *No. HP Klien*: {$customerPhone}\n"
                        . "• *Cabang Studio*: {$outletName}\n"
                        . "• *Layanan*: {$serviceNames}\n"
                        . "• *Tanggal*: {$bookingDate}\n"
                        . "• *Jam Sesi*: {$timeRange}\n"
                        . "• *Sumber*: {$sourceLabel}\n"
                        . ($notes !== '' ? "• *Catatan Klien*: {$notes}\n" : '')
                        . "\n{$closing}";

                    CommunicationService::sendWhatsApp($phone, $msg, $booking->id);
                } else {
                    Log::warning("Stylist {$stylist->name} has no phone number configured for booking {$booking->booking_code}");
                }
            }

            // 2. Email Notification to Capster / Stylist
            if ($sendEmail && CommunicationService::isEmailEnabled()) {
                $stylistEmail = $stylist->user?->email ?? null;
                if (!empty($stylistEmail)) {
                    $subjectPrefix = $action === 'checked_in'
                        ? 'Klien Check-In'
                        : ($action === 'confirmed' ? 'Jadwal Klien Terkonfirmasi' : 'Pemberitahuan Klien Baru');
                    $subject = "[{$subjectPrefix}] {$customerName} — {$bookingDate} {$startTime} WIB ({$booking->booking_code})";
                    $dashboardUrl = url('/stylist/dashboard');

                    $notesRow = $notes !== ''
                        ? "<tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Catatan Klien:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($notes) . "</td></tr>"
                        : '';

                    $emailBody = "
                        <div style='font-family: Arial, sans-serif; padding: 25px; color: #222; max-width: 580px; margin: 0 auto; border: 1px solid #eaeaea; border-radius: 16px; background: #ffffff;'>
                            <div style='text-align: center; margin-bottom: 20px;'>
                                <img src='https://defineyoumore.com/logo/logo.png' alt='MORE Hair Studio' style='height: 36px; margin: 0 auto 8px auto; display: block;' />
                                <p style='color: #0A3D91; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-top: 4px;'>Notifikasi Jadwal Hair Artist / Capster</p>
                            </div>

                            <p>Halo <strong>" . e($stylist->name) . "</strong>,</p>
                            <p>Anda memiliki jadwal klien di <strong>" . e($outletName) . "</strong> pada <strong>{$bookingDate} pukul {$timeRange}</strong>:</p>

                            <table style='width: 100%; border-collapse: collapse; margin: 18px 0; font-size: 13px;'>
                                <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Kode Booking:</td><td style='padding: 8px 0; font-weight: bold; text-align: right; font-family: monospace;'>{$booking->booking_code}</td></tr>
                                <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Nama Klien:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($customerName) . "</td></tr>
                                <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>No. HP Klien:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($customerPhone) . "</td></tr>
                                <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Layanan:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($serviceNames) . "</td></tr>
                                <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Tanggal &amp; Jam Sesi:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>{$bookingDate} &bull; {$timeRange}</td></tr>
                                <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Sumber Order:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>{$sourceLabel}</td></tr>
                                {$notesRow}
                            </table>

                            <div style='text-align: center; margin: 22px 0;'>
                                <a href='{$dashboardUrl}' style='display: inline-block; padding: 11px 22px; background-color: #0A3D91; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 12px; border-radius: 8px;'>Buka Dasbor Stylist</a>
                            </div>

                            <p style='font-size: 11px; color: #999; text-align: center; margin-top: 18px; border-top: 1px solid #f0f0f0; padding-top: 14px;'>Email pemberitahuan otomatis dari sistem reservasi MORE Hair Studio.</p>
                        </div>
                    ";

                    CommunicationService::sendEmail(
                        $stylistEmail,
                        $subject,
                        $emailBody,
                        null,
                        null,
                        $booking->id,
                        $booking->customer_id
                    );
                } else {
                    Log::info("Stylist {$stylist->name} has no linked user email for booking {$booking->booking_code}");
                }
            }
        } catch (\Throwable $e) {
            Log::error("Failed to notify stylist: " . $e->getMessage());
        }
    }

    /**
     * Process active automations mapped to event.
     */
    protected function processAutomations(string $eventType, Booking $booking, $ticket = null): void
    {
        try {
            $automations = DB::table('whatsapp_automations')
                ->where('event_type', $eventType)
                ->where('is_active', true)
                ->get();

            foreach ($automations as $auto) {
                // Scope to outlet
                if (!empty($auto->outlet_id) && $auto->outlet_id != $booking->outlet_id) {
                    continue;
                }

                // Determine recipient phone
                $phone = null;
                if ($auto->recipient === 'stylist') {
                    $stylist = $booking->stylist ?: Stylist::find($booking->stylist_id);
                    $rawPhone = $stylist?->phone ?: ($stylist?->user?->phone ?? null);
                    $phone = $rawPhone ? PhoneNormalizer::normalize($rawPhone) : null;
                } else {
                    $phone = $booking->customer?->phone ? PhoneNormalizer::normalize($booking->customer->phone) : null;
                }

                if (!$phone) {
                    continue;
                }

                // Load template
                $template = DB::table('whatsapp_templates')
                    ->where('template_name', $auto->template_name)
                    ->where('is_active', true)
                    ->first();

                if ($template) {
                    $bodyText = $this->resolveMessageVariables($template->body, $booking, $ticket);
                    
                    $beforeId = (int) (\App\Domains\WhatsApp\Models\WhatsAppMessage::where('booking_id', $booking->id)->max('id') ?? 0);

                    // If automation has include_qr enabled, send QR code image with caption
                    if (!empty($auto->include_qr)) {
                        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($booking->booking_code);
                        $imgRes = CommunicationService::sendWhatsAppImage($phone, $qrUrl, $booking->id, $bodyText);

                        // If image sending failed, fallback to plain text message
                        if (!($imgRes['success'] ?? false)) {
                            CommunicationService::sendWhatsApp($phone, $bodyText, $booking->id);
                        }
                    } else {
                        // Dispatch text message
                        CommunicationService::sendWhatsApp($phone, $bodyText, $booking->id);
                    }

                    // Tag sent automation message with its template name so end-to-end WA stage tracker identifies it
                    \App\Domains\WhatsApp\Models\WhatsAppMessage::where('booking_id', $booking->id)
                        ->where('id', '>', $beforeId)
                        ->whereNull('template_name')
                        ->update(['template_name' => $auto->template_name]);

                    // Dispatch attachment file if configured in template
                    if (!empty($template->file_path)) {
                        $fileUrl = asset($template->file_path);
                        CommunicationService::sendWhatsAppDocument(
                            $phone,
                            $fileUrl,
                            basename($template->file_path),
                            $booking->id
                        );
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Error processing automations for {$eventType}: " . $e->getMessage());
        }
    }

    /**
     * Resolve placeholder template bindings.
     */
    protected function resolveMessageVariables(string $text, Booking $booking, $ticket = null): string
    {
        $customerName = $booking->customer->name ?? 'Guest';
        $bookingDate = $booking->booking_date->format('d M Y');
        $items = $booking->items()->with('service')->get();
        $firstItem = $items->first();
        $bookingTime = $firstItem ? substr($firstItem->start_time, 0, 5) : 'Sesuai Jadwal';
        $serviceNames = $items->map(fn($i) => $i->service->name)->implode(', ');
        $outletName = $booking->outlet->name ?? 'More Hair Studio';
        $barberName = $booking->stylist->name ?? 'Barber';
        $bookingCode = $booking->booking_code;
        $ticketUrl = url("/booking/ticket/{$bookingCode}");
        $passcode = $ticket->passcode ?? '';

        $replacements = [
            '{{customer_name}}' => $customerName,
            '{{booking_date}}' => $bookingDate,
            '{{booking_time}}' => $bookingTime,
            '{{outlet_name}}' => $outletName,
            '{{barber_name}}' => $barberName,
            '{{service_name}}' => $serviceNames,
            '{{booking_code}}' => $bookingCode,
            '{{ticket_url}}' => $ticketUrl,
            '{{passcode}}' => $passcode,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }

    /**
     * Subscribe map registration.
     */
    public function subscribe($events): array
    {
        return [
            BookingCreated::class => 'handleBookingCreated',
            BookingConfirmed::class => 'handleBookingConfirmed',
            BookingCancelled::class => 'handleBookingCancelled',
            BookingRescheduled::class => 'handleBookingRescheduled',
            BookingCheckedIn::class => 'handleBookingCheckedIn',
            BookingExpired::class => 'handleBookingExpired',
            BookingCompleted::class => 'handleBookingCompleted',
        ];
    }
}
