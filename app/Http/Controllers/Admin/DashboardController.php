<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Domains\Booking\Models\Booking;
use App\Domains\Customer\Models\Customer;
use App\Domains\Outlet\Models\Outlet;
use App\Domains\CRM\Services\CRMAnalyticsService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    /**
     * Render the admin dashboard.
     */
    public function index()
    {
        if (auth()->user()->role !== 'super_admin') {
            return redirect()->route('dashboard');
        }

        $totalBookings = Booking::count();
        $totalRevenue = Booking::where('status', 'completed')->sum('net_amount');
        $totalCustomers = Customer::count();
        $totalOutlets = Outlet::count();

        $recentBookings = Booking::with(['customer', 'outlet', 'stylist'])
            ->latest()
            ->paginate(10, ['*'], 'bookingsPage')
            ->withQueryString();

        $users = User::with(['outlet', 'stylist'])
            ->latest()
            ->paginate(10, ['*'], 'usersPage')
            ->withQueryString();
        $referralStats = CRMAnalyticsService::getReferralSourceRankings();

        return view('admin.dashboard', compact(
            'totalBookings', 'totalRevenue', 'totalCustomers', 'totalOutlets', 'recentBookings', 'users', 'referralStats'
        ));
    }

    /**
     * Permanently delete a booking order (e.g. test order) and all linked records/files
     * so production analytics, revenue, and logs stay 100% clean. (Super Admin Only)
     */
    public function destroyBooking($id)
    {
        if (!auth()->check() || !auth()->user()->isSuperAdmin()) {
            abort(403);
        }

        $booking = Booking::with(['customer'])->findOrFail($id);
        $bookingCode = $booking->booking_code;
        $customerName = $booking->customer?->name ?? 'Tamu';

        DB::transaction(function () use ($booking) {
            // 1. Delete generated QR & PDF files on disk if any
            if (Schema::hasTable('booking_tickets')) {
                $tickets = DB::table('booking_tickets')->where('booking_id', $booking->id)->get();
                foreach ($tickets as $t) {
                    foreach (['qr_code_path', 'pdf_path'] as $col) {
                        $val = $t->{$col} ?? null;
                        if ($val && str_starts_with($val, '/storage/')) {
                            $rel = substr($val, 9);
                            if (Storage::disk('public')->exists($rel)) {
                                Storage::disk('public')->delete($rel);
                            }
                        }
                    }
                }
                DB::table('booking_tickets')->where('booking_id', $booking->id)->delete();
            }

            // 2. Clean nullable-FK related tables so test orders leave zero stray records
            if (Schema::hasTable('whatsapp_messages')) {
                DB::table('whatsapp_messages')->where('booking_id', $booking->id)->delete();
            }
            if (Schema::hasTable('email_logs')) {
                DB::table('email_logs')->where('booking_id', $booking->id)->delete();
            }
            if (Schema::hasTable('pos_transactions')) {
                DB::table('pos_transactions')->where('booking_id', $booking->id)->delete();
            }

            // 3. Delete booking (cascades booking_items, booking_status_histories, payments, reviews)
            $booking->delete();
        });

        return back()->with('success', "Reservasi {$bookingCode} ({$customerName}) beserta tiket, pembayaran, dan log terkait berhasil dihapus permanen.");
    }
}
