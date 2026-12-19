<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Domains\Outlet\Models\Outlet;
use App\Domains\Service\Models\Service;
use App\Domains\Service\Models\ServiceCategory;
use App\Domains\Stylist\Models\Stylist;
use App\Domains\Customer\Models\Customer;
use App\Domains\Customer\Services\PhoneNormalizer;
use App\Domains\Promotion\Models\Promotion;
use App\Domains\Booking\Services\AvailabilityService;
use App\Domains\Booking\Actions\CreateBooking;
use App\Domains\Booking\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $walkIn = $request->has('walk_in') && $request->walk_in != '0' && $request->walk_in !== 'false';
        $preselectedOutletId = $request->get('outlet_id');
        $preselectedServiceId = $request->get('service_id');
        $stylistParam = $request->get('stylist_id') ?? $request->get('stylist');
        $preselectedStylistId = null;

        if ($stylistParam) {
            if (is_numeric($stylistParam)) {
                $stylistObj = Stylist::find($stylistParam);
            } else {
                $clean = strtolower(trim($stylistParam));
                $stylistObj = Stylist::where('status', 'active')
                    ->where(function($q) use ($clean) {
                        $q->where('slug', $clean)
                          ->orWhereRaw('LOWER(name) = ?', [$clean])
                          ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [$clean])
                          ->orWhereRaw("LOWER(REPLACE(name, ' ', '')) = ?", [$clean]);
                    })
                    ->first();
            }

            if ($stylistObj) {
                $preselectedStylistId = $stylistObj->id;
                if (!$preselectedOutletId) {
                    $preselectedOutletId = $stylistObj->outlet_id;
                }
            }
        }

        $outlets = Outlet::where('status', 'active')->get();
        $categories = ServiceCategory::whereHas('services', function ($q) {
            $q->where('is_active', true);
        })->get();

        // Fetch all outlet overrides in a single bulk query to eliminate loop DB calls
        $allOverrides = DB::table('outlet_services')
            ->get()
            ->groupBy('service_id');

        $services = Service::where('is_active', true)
            ->with(['category', 'outlets'])
            ->get()
            ->map(function ($s) use ($allOverrides) {
                $s->outlet_overrides = $allOverrides->get($s->id, collect())->keyBy('outlet_id');
                return $s;
            });

        $today = Carbon::today()->toDateString();
        $stylists = Stylist::where('status', 'active')
            ->with([
                'schedules',
                'disabledServices:id',
                'leaves' => function ($q) {
                    $q->where('status', 'approved');
                }
            ])
            ->get()
            ->map(function ($st) use ($today) {
                $st->leave_ranges = $st->leaves->map(function ($l) {
                    return [
                        'start' => substr($l->start_date, 0, 10),
                        'end' => substr($l->end_date, 0, 10),
                        'reason' => $l->reason ?: 'Cuti / Libur',
                    ];
                })->values();

                $st->is_on_leave_today = $st->leave_ranges->contains(function ($r) use ($today) {
                    return $today >= $r['start'] && $today <= $r['end'];
                });

                $st->disabled_service_ids = $st->disabledServices
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all();

                return $st;
            });

        // Prevent preselected service from bypassing stylist's hidden services via URL params
        if ($preselectedStylistId && $preselectedServiceId) {
            $matchedStylist = $stylists->firstWhere('id', (int) $preselectedStylistId);
            if ($matchedStylist && in_array((int) $preselectedServiceId, $matchedStylist->disabled_service_ids ?? [], true)) {
                $preselectedServiceId = null;
            }
        }

        // Pada mode Walk-In:
        // 1. Kategori layanan yang sudah melewati batas last order hari ini otomatis ditutup dan tidak dimunculkan
        // 2. Stylist yang sedang cuti hari ini tidak akan dimunculkan
        if ($walkIn) {
            $categories = $categories->filter(function ($cat) {
                return !$cat->isPastLastOrderToday();
            })->values();

            $validCatIds = $categories->pluck('id')->toArray();
            $services = $services->filter(function ($s) use ($validCatIds) {
                return in_array($s->service_category_id, $validCatIds);
            })->values();

            $stylists = $stylists->filter(function ($st) {
                return !$st->is_on_leave_today;
            })->values();
        }

        return view('booking.booking-wizard', compact(
            'outlets', 'categories', 'services', 'stylists', 'walkIn', 
            'preselectedOutletId', 'preselectedServiceId', 'preselectedStylistId'
        ));
    }

    public function getSlots(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|integer',
            'service_id' => 'nullable|integer',
            'date' => 'required|date',
            'walk_in' => 'nullable|boolean'
        ]);

        $outletId = (int)$request->outlet_id;
        $hasExplicitService = $request->filled('service_id');
        $serviceId = $hasExplicitService ? (int)$request->service_id : null;
        if (!$serviceId) {
            $outlet = Outlet::find($outletId);
            $firstService = $outlet ? $outlet->services()->wherePivot('is_active', true)->first() : null;
            $serviceId = $firstService ? $firstService->id : 1;
        }

        $date = $request->date;
        $isWalkIn = filter_var($request->get('walk_in', false), FILTER_VALIDATE_BOOLEAN);

        $stylists = Stylist::where('outlet_id', $outletId)
            ->where('status', 'active')
            ->with('disabledServices:id')
            ->get();

        $availability = new AvailabilityService();
        $slots = [];
        $busyIntervals = [];
        $workingHours = [];
        $freeWindows = [];
        $liveStatus = [];

        // Auto-expire any past no-show bookings for this outlet so expired slots are immediately freed
        Booking::autoExpireNoShows($outletId);

        $carbonDate = Carbon::parse($date);
        $dayOfWeek = $carbonDate->dayOfWeek;
        $outlet = Outlet::find($outletId);
        $leadTimeHours = $outlet ? (int)$outlet->booking_lead_time_hours : 1;

        $targetService = Service::with('category')->find($serviceId);
        $categoryLastOrder = ($targetService && $targetService->category && !empty($targetService->category->last_order_time))
            ? substr($targetService->category->last_order_time, 0, 5)
            : null;

        $dayName = strtolower($carbonDate->format('l'));
        $outletHours = ($outlet && isset($outlet->opening_hours[$dayName])) ? $outlet->opening_hours[$dayName] : null;
        $defaultOpen = ($outletHours && isset($outletHours['open'])) ? $outletHours['open'] : '10:00';
        $defaultClose = ($outletHours && isset($outletHours['close'])) ? $outletHours['close'] : '21:00';
        $isOutletOpen = $outletHours ? (bool)($outletHours['is_open'] ?? true) : true;

        foreach ($stylists as $stylist) {
            $disabledIdsForStylist = $stylist->disabledServices->pluck('id')->map(fn ($id) => (int) $id)->all();
            $offersService = !$hasExplicitService || !in_array((int) $serviceId, $disabledIdsForStylist, true);

            $slots[$stylist->id] = $offersService
                ? $availability->getAvailableSlots(
                    $outletId,
                    $stylist->id,
                    $serviceId,
                    $date,
                    $isWalkIn,
                    $hasExplicitService
                )
                : [];

            // Cek apakah stylist sedang cuti pada tanggal ini
            $isOnLeave = DB::table('stylist_leaves')
                ->where('stylist_id', $stylist->id)
                ->where('status', 'approved')
                ->where('start_date', '<=', $date)
                ->where('end_date', '>=', $date)
                ->exists();

            $schedule = DB::table('stylist_schedules')
                ->where('stylist_id', $stylist->id)
                ->where('day_of_week', $dayOfWeek)
                ->first();

            $isWorking = $offersService && (!$isOnLeave) && $isOutletOpen && ($schedule ? (bool)$schedule->is_working : true);
            // Jam operasional setiap stylist otomatis mengikuti jam operasional outlet pada hari tersebut
            $startTime = $defaultOpen;
            $endTime = $defaultClose;

            $workingHours[$stylist->id] = [
                'is_working' => $isWorking,
                'is_on_leave' => $isOnLeave,
                'offers_service' => $offersService,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'last_order_time' => $categoryLastOrder,
            ];

            // Existing bookings for this stylist
            $stylistBookings = Booking::where('stylist_id', $stylist->id)
                ->whereDate('booking_date', $date)
                ->whereNotIn('status', ['cancelled', 'expired'])
                ->with(['items.service'])
                ->get();

            $intervals = [];
            foreach ($stylistBookings as $b) {
                foreach ($b->items as $item) {
                    $serviceName = $item->service ? $item->service->name : 'Haircut & Grooming';
                    $intervals[] = [
                        'start' => substr($item->start_time, 0, 5),
                        'end' => substr($item->end_time, 0, 5),
                        'type' => 'booking',
                        'service_name' => $serviceName,
                        'label' => 'Terisi'
                    ];
                }
            }

            // Sort intervals chronologically
            usort($intervals, function ($a, $b) {
                return strcmp($a['start'], $b['start']);
            });

            $busyIntervals[$stylist->id] = $intervals;

            // Check real-time treatment right now
            $nowTime = Carbon::now()->format('H:i:s');
            $activeBooking = Booking::where('stylist_id', $stylist->id)
                ->whereDate('booking_date', Carbon::today())
                ->whereIn('status', ['confirmed', 'checked_in'])
                ->whereHas('items', function($q) use ($nowTime) {
                    $q->where('start_time', '<=', $nowTime)
                      ->where('end_time', '>=', $nowTime);
                })
                ->with(['items.service', 'customer'])
                ->first();

            $liveStatus[$stylist->id] = [
                'is_busy' => $activeBooking !== null,
                'service_name' => $activeBooking?->items->first()?->service?->name ?? null,
                'finish_time' => $activeBooking ? substr($activeBooking->items->first()?->end_time ?? '', 0, 5) : null,
                'status_label' => $activeBooking ? 'Sedang Melayani Customer' : 'Kursi Siap • Tersedia Sekarang',
            ];

            // Calculate free windows if stylist is working
            if ($isWorking) {
                $freeWindows[$stylist->id] = $this->calculateFreeWindows($startTime, $endTime, $intervals);
            } else {
                $freeWindows[$stylist->id] = [];
            }
        }

        // Filter stylist yang benar-benar bertugas pada tanggal ini (tidak sedang cuti)
        $availableStylists = $stylists->filter(function ($st) use ($workingHours) {
            return !empty($workingHours[$st->id]['is_working']);
        })->values();

        return response()->json([
            'slots' => $slots,
            'stylists' => $availableStylists,
            'all_stylists' => $stylists,
            'busy_intervals' => $busyIntervals,
            'free_windows' => $freeWindows,
            'working_hours' => $workingHours,
            'live_status' => $liveStatus,
            'lead_time_hours' => $leadTimeHours,
            'lead_time_minutes' => 15,
            'category_last_order' => $categoryLastOrder,
            'server_time' => Carbon::now()->format('H:i'),
            'today_date' => Carbon::today()->toDateString()
        ]);
    }

    private function calculateFreeWindows(string $dayStart, string $dayEnd, array $busyIntervals): array
    {
        $windows = [];
        $current = $dayStart;

        foreach ($busyIntervals as $interval) {
            $intStart = $interval['start'];
            $intEnd = $interval['end'];

            if ($intStart > $current) {
                $windows[] = [
                    'start' => $current,
                    'end' => $intStart,
                ];
            }
            if ($intEnd > $current) {
                $current = $intEnd;
            }
        }

        if ($current < $dayEnd) {
            $windows[] = [
                'start' => $current,
                'end' => $dayEnd,
            ];
        }

        return $windows;
    }

    public function getMonthOccupancy(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|integer',
            'year' => 'required|integer',
            'month' => 'required|integer|between:1,12',
        ]);

        $outletId = (int)$request->outlet_id;
        $year = (int)$request->year;
        $month = (int)$request->month;

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $bookings = Booking::where('outlet_id', $outletId)
            ->whereDate('booking_date', '>=', $startDate->toDateString())
            ->whereDate('booking_date', '<=', $endDate->toDateString())
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->select('booking_date', DB::raw('count(*) as count'))
            ->groupBy('booking_date')
            ->pluck('count', 'booking_date')
            ->toArray();

        return response()->json([
            'occupancy' => $bookings,
            'year' => $year,
            'month' => $month,
        ]);
    }

    public function checkInterval(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|integer',
            'stylist_id' => 'required|integer',
            'service_id' => 'required|integer',
            'date' => 'required|date',
            'time' => 'required|string',
            'walk_in' => 'nullable|boolean'
        ]);

        $availability = new AvailabilityService();
        $res = $availability->isIntervalAvailable(
            (int)$request->outlet_id,
            (int)$request->stylist_id,
            (int)$request->service_id,
            $request->date,
            $request->time,
            filter_var($request->get('walk_in', false), FILTER_VALIDATE_BOOLEAN)
        );

        return response()->json($res);
    }

    public function lookupCustomer(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|min:9'
        ]);

        $phone = $request->phone;
        $normalized = PhoneNormalizer::normalize($phone);

        $customer = Customer::where('phone', $normalized)
            ->orWhere('whatsapp_phone', $normalized)
            ->orWhere('phone', $phone)
            ->first();

        if ($customer) {
            return response()->json([
                'found' => true,
                'customer' => [
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'birth_date' => $customer->birth_date ? $customer->birth_date->toDateString() : '',
                    'gender' => $customer->gender,
                    'referral_source' => $customer->latest_acquisition_source ?? $customer->first_acquisition_source ?? ''
                ]
            ]);
        }

        return response()->json(['found' => false]);
    }

    public function applyPromo(Request $request)
    {
        $request->validate([
            'promo_code' => 'required|string',
            'service_price' => 'required|numeric'
        ]);

        $promoCode = trim($request->promo_code);
        $price = $request->service_price;

        $promo = Promotion::where('promo_code', $promoCode)
            ->where(function ($q) {
                $q->whereNull('start_at')->orWhere('start_at', '<=', Carbon::now());
            })
            ->where(function ($q) {
                $q->whereNull('end_at')->orWhere('end_at', '>=', Carbon::now());
            })
            ->first();

        if (!$promo) {
            return response()->json(['success' => false, 'message' => 'Kode promo tidak valid atau telah kedaluwarsa.']);
        }

        if ($promo->usage_limit !== null && $promo->usage_count >= $promo->usage_limit) {
            return response()->json(['success' => false, 'message' => 'Limit penggunaan kode promo ini sudah habis.']);
        }

        if ($price < $promo->minimum_transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Minimum transaksi untuk promo ini adalah Rp ' . number_format($promo->minimum_transaction, 0, ',', '.')
            ]);
        }

        if ($promo->discount_type === 'percentage') {
            $discount = ($price * $promo->discount_value) / 100;
            if ($promo->maximum_discount !== null && $discount > $promo->maximum_discount) {
                $discount = $promo->maximum_discount;
            }
        } else {
            $discount = min($promo->discount_value, $price);
        }

        return response()->json([
            'success' => true,
            'discount' => $discount,
            'message' => 'Kode promo berhasil digunakan!'
        ]);
    }

    public function confirmBooking(Request $request)
    {
        $request->validate([
            'phone' => 'required|min:9',
            'customer_name' => 'required|string|min:3',
            'email' => 'nullable|email',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'referral_source' => 'nullable|string|max:255',
            'outlet_id' => 'required|integer',
            'service_id' => 'required|integer',
            'stylist_id' => 'required|integer',
            'booking_date' => 'required_without:is_walk_in|nullable|date',
            'booking_time' => 'required_without:is_walk_in|nullable|string',
            'promo_code' => 'nullable|string',
            'payment_method' => 'required|string',
            'notes' => 'nullable|string',
            'is_walk_in' => 'nullable|boolean'
        ]);

        try {
            $isWalkIn = filter_var($request->is_walk_in, FILTER_VALIDATE_BOOLEAN);
            $bookingDate = $isWalkIn ? Carbon::today()->toDateString() : $request->booking_date;
            $bookingTime = $isWalkIn ? ($request->booking_time ?: Carbon::now()->format('H:i')) : $request->booking_time;
            $normalizedPhone = PhoneNormalizer::normalize($request->phone);

            // Idempotency / Duplicate Submission Protection:
            // Check if identical booking was already created in the last 30 seconds for the same customer, outlet, stylist, date & time
            $existingBooking = Booking::whereHas('customer', function ($q) use ($normalizedPhone) {
                    $q->where('phone', $normalizedPhone);
                })
                ->where('outlet_id', $request->outlet_id)
                ->where('stylist_id', $request->stylist_id)
                ->whereDate('booking_date', $bookingDate)
                ->where('source', $isWalkIn ? 'walk_in' : 'website')
                ->whereNotIn('status', ['cancelled', 'expired'])
                ->where('created_at', '>=', Carbon::now()->subSeconds(30))
                ->latest()
                ->first();

            if ($existingBooking) {
                $isGatewayActive = \App\Domains\CMS\Services\CmsService::get('payment_gateway_active') === 'true';
                if ($isGatewayActive && $request->payment_method === 'midtrans') {
                    $payment = $existingBooking->payments()->latest()->first();
                    if ($payment && $payment->transaction_reference) {
                        return response()->json([
                            'success' => true,
                            'redirect_url' => $payment->transaction_reference,
                            'duplicate_prevented' => true
                        ]);
                    }
                }

                if ($isWalkIn) {
                    return response()->json([
                        'success' => true,
                        'redirect_url' => route('tablet.check-in', ['status' => "Walk-In booking berhasil dibuat: {$existingBooking->booking_code}"]),
                        'duplicate_prevented' => true
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'redirect_url' => route('booking.success', ['token' => $existingBooking->booking_token]),
                    'duplicate_prevented' => true
                ]);
            }

            $createBooking = new CreateBooking();
            
            $booking = $createBooking->execute([
                'phone' => $normalizedPhone,
                'customer_name' => $request->customer_name,
                'email' => $request->email,
                'birth_date' => $request->birth_date,
                'gender' => $request->gender,
                'referral_source' => $request->referral_source,
                'outlet_id' => $request->outlet_id,
                'service_id' => $request->service_id,
                'stylist_id' => $request->stylist_id,
                'booking_date' => $bookingDate,
                'booking_time' => $bookingTime,
                'promo_code' => $request->promo_code,
                'payment_method' => $request->payment_method,
                'notes' => $request->notes,
                'source' => $isWalkIn ? 'walk_in' : 'website'
            ]);

            $isGatewayActive = \App\Domains\CMS\Services\CmsService::get('payment_gateway_active') === 'true';

            if ($isGatewayActive && $request->payment_method === 'midtrans') {
                $params = [
                    'transaction_details' => [
                        'order_id' => $booking->booking_code . '-' . time(),
                        'gross_amount' => (int)$booking->net_amount,
                    ],
                    'customer_details' => [
                        'first_name' => $booking->customer->name,
                        'email' => $booking->customer->email,
                        'phone' => $booking->customer->phone,
                    ]
                ];

                $transaction = \App\Domains\Payment\Services\MidtransService::createTransaction($params);

                $payment = $booking->payments()->first();
                if ($payment) {
                    $payment->update([
                        'transaction_reference' => $transaction->redirect_url
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'redirect_url' => $transaction->redirect_url
                ]);
            }

            if ($request->is_walk_in) {
                return response()->json([
                    'success' => true,
                    'redirect_url' => route('tablet.check-in', ['status' => "Walk-In booking berhasil dibuat: {$booking->booking_code}"])
                ]);
            }

            return response()->json([
                'success' => true,
                'redirect_url' => route('booking.success', ['token' => $booking->booking_token])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    public function success($token)
    {
        $booking = Booking::where('booking_token', $token)
            ->with(['customer', 'outlet', 'stylist', 'items.service'])
            ->firstOrFail();

        return view('booking.success', compact('booking'));
    }
}
