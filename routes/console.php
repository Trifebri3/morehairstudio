<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Domains\Booking\Models\Booking;
use Carbon\Carbon;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-complete active treatments based on check-in time and service duration (runs every minute)
Artisan::command('bookings:auto-complete', function () {
    $count = Booking::autoCompleteDueBookings();
    $this->info("Auto-completed {$count} due bookings successfully.");
})->purpose('Auto-complete treatments whose service duration has elapsed after check-in');

Schedule::call(function () {
    Booking::autoCompleteDueBookings();
})->everyMinute();

// Auto-cancel / expire no-show bookings that missed the outlet's configured check-in grace period (runs every minute)
Artisan::command('bookings:auto-expire', function () {
    $count = Booking::autoExpireNoShows();
    $this->info("Auto-expired {$count} no-show bookings past check-in grace period. Slots freed.");
})->purpose('Auto-expire bookings where customer did not check in within outlet grace period');

Schedule::call(function () {
    Booking::autoExpireNoShows();
})->everyMinute();

// Hourly Booking Reminder Job
Schedule::call(function () {
    $reminderMinutes = config('booking.reminder_before_minutes', 1440); // default to 24 hours (1440 mins)

    $bookings = Booking::where('status', 'confirmed')
        ->where('booking_date', '>=', Carbon::today())
        ->with('items')
        ->get();

    foreach ($bookings as $booking) {
        $item = $booking->items->first();
        if (!$item) {
            continue;
        }

        $bookingTime = Carbon::parse($booking->booking_date->format('Y-m-d') . ' ' . $item->start_time);
        $diff = Carbon::now()->diffInMinutes($bookingTime, false);

        // If the booking is in the future and within the reminder window
        if ($diff > 0 && $diff <= $reminderMinutes) {
            // Check if reminder was already sent
            $alreadySent = Illuminate\Support\Facades\DB::table('whatsapp_messages')
                ->where('booking_id', $booking->id)
                ->where('template_name', 'booking_reminder')
                ->exists();

            if (!$alreadySent) {
                $booking->customer->notify(new \App\Notifications\BookingReminderNotification($booking));
            }
        }
    }
})->hourly();

// Automated 20-Minute Pre-Check-In WhatsApp Confirmation (runs every minute, idempotent per booking)
Artisan::command('bookings:send-checkin-reminders', function () {
    $res = \App\Domains\Booking\Services\BookingLifecycleWaService::dispatchUpcomingCheckinReminders(20);
    $this->info("T-20m Check-in WA Confirmation: checked={$res['checked']} sent={$res['sent']} skipped={$res['skipped']} failed={$res['failed']}");
})->purpose('Send automatic WhatsApp attendance confirmation 20 minutes before scheduled check-in');

Schedule::command('bookings:send-checkin-reminders')->everyMinute();

// Daily Automated Database Backup at 02:00 AM with 7-day auto-pruning retention
Schedule::command('db:backup --retention=7')
    ->dailyAt('02:00')
    ->onFailure(function () {
        Illuminate\Support\Facades\Log::error('Scheduled daily database backup failed at 02:00 AM.');
        \App\Services\ItReportAndAlertService::sendIncidentAlert(
            'database_backup_failed',
            'critical',
            'Auto-Backup Database Harian (02:00 WIB) Gagal',
            [
                'Perintah' => 'php artisan db:backup --retention=7',
                'Waktu' => now()->format('d M Y H:i:s') . ' WIB',
                'Saran' => 'Periksa ruang disk server dan izin folder storage/app/backups melalui IT Console.',
            ],
            'daily_backup_failed'
        );
    });

// Automated System Health & SLA Uptime Monitoring Probe (every 5 minutes)
Artisan::command('it:health-check', function () {
    $snapshot = \App\Services\SystemHealthService::capture(true);
    $this->info("Health check recorded: status={$snapshot['status']} db_latency={$snapshot['db_latency_ms']}ms");
})->purpose('Capture system health and SLA uptime snapshot for IT Console');

Schedule::command('it:health-check')->everyFiveMinutes();

// Automated Daily IT & Operations Executive Report Email (every day at 21:30 WIB to trygaming303@gmail.com)
Artisan::command('it:daily-report {--email= : Optional override recipient email}', function () {
    $override = $this->option('email') ?: null;
    $res = \App\Services\ItReportAndAlertService::sendDailyReport($override);
    if ($res['success'] ?? false) {
        $this->info($res['message']);
    } else {
        $this->error($res['message'] ?? 'Gagal mengirim laporan harian IT.');
    }
})->purpose('Send comprehensive daily IT, SLA, security, and operations summary email');

Schedule::command('it:daily-report')->dailyAt('21:30');

