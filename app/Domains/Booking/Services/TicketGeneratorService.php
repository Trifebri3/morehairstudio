<?php

namespace App\Domains\Booking\Services;

use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingTicket;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class TicketGeneratorService
{
    /**
     * Generate or retrieve a booking ticket, including QR and PDF document.
     */
    public static function generateForBooking(Booking $booking): BookingTicket
    {
        // 1. Get or create ticket (idempotency)
        $ticket = BookingTicket::firstOrCreate([
            'booking_id' => $booking->id
        ], [
            'ticket_code' => $booking->booking_code,
            'passcode' => str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT),
        ]);

        // Ensure ticket_code matches booking_code
        if ($ticket->ticket_code !== $booking->booking_code) {
            $ticket->update(['ticket_code' => $booking->booking_code]);
        }

        // Ensure folders exist
        if (!Storage::disk('public')->exists('tickets')) {
            Storage::disk('public')->makeDirectory('tickets');
        }

        // 2. Generate local QR Code encoding the Booking Code
        $cleanBookingCode = trim($booking->booking_code);
        $qrFilename = "tickets/qr_{$cleanBookingCode}.png";
        $localExists = Storage::disk('public')->exists($qrFilename);

        if (!$localExists || empty($ticket->qr_code_path)) {
            $qrApiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($cleanBookingCode);

            try {
                // Fetch and save QR Code locally with short timeout & SSL-safe context
                $ctx = stream_context_create([
                    'http' => ['timeout' => 5],
                    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
                ]);
                $qrContent = @file_get_contents($qrApiUrl, false, $ctx);
                if ($qrContent) {
                    Storage::disk('public')->put($qrFilename, $qrContent);
                    $ticket->update(['qr_code_path' => '/storage/' . $qrFilename]);
                } else {
                    $ticket->update(['qr_code_path' => $qrApiUrl]);
                }
            } catch (\Exception $e) {
                Log::error("QR Generation failed: " . $e->getMessage());
                $ticket->update(['qr_code_path' => $qrApiUrl]);
            }
        }

        // 3. Generate PDF if missing
        if (empty($ticket->pdf_path)) {
            try {
                $outlet = $booking->outlet;
                $customer = $booking->customer;
                $stylist = $booking->stylist;
                $items = $booking->items()->with('service')->get();

                $qrPathOrUrl = $ticket->qr_code_path;
                $localQrFile = storage_path('app/public/' . $qrFilename);
                if (is_file($localQrFile) && is_readable($localQrFile)) {
                    $qrPathOrUrl = 'data:image/png;base64,' . base64_encode((string) file_get_contents($localQrFile));
                } elseif (!filter_var($qrPathOrUrl, FILTER_VALIDATE_URL)) {
                    $qrPathOrUrl = public_path($qrPathOrUrl);
                }

                $data = [
                    'booking' => $booking,
                    'ticket' => $ticket,
                    'outlet' => $outlet,
                    'customer' => $customer,
                    'stylist' => $stylist,
                    'items' => $items,
                    'qrCodeUrl' => $qrPathOrUrl
                ];

                $html = view('emails.ticket_pdf', $data)->render();
                
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
                $pdfFilename = "tickets/ticket_{$ticket->id}.pdf";
                Storage::disk('public')->put($pdfFilename, $pdf->output());
                
                $ticket->update(['pdf_path' => '/storage/' . $pdfFilename]);
            } catch (\Exception $e) {
                Log::error("PDF Ticket Generation failed: " . $e->getMessage());
            }
        }

        return $ticket;
    }
}
