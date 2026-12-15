<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Services\BookingLifecycleWaService;
use App\Domains\Review\Models\Review;
use App\Domains\Stylist\Models\Stylist;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Show public customer satisfaction & testimonial form linked from WhatsApp Thank-You message.
     */
    public function show(string $token)
    {
        $booking = Booking::where('booking_token', $token)
            ->orWhere('booking_code', $token)
            ->with(['customer', 'outlet', 'stylist', 'items.service', 'review'])
            ->firstOrFail();

        $googleReviewUrl = BookingLifecycleWaService::getGoogleReviewUrl($booking);
        $existingReview = $booking->review;

        return view('public.review-form', compact('booking', 'googleReviewUrl', 'existingReview'));
    }

    /**
     * Save customer review & testimonial, auto-approve so it syncs immediately to the website,
     * and refresh the assigned Hair Stylist's average rating.
     */
    public function store(Request $request, string $token)
    {
        $booking = Booking::where('booking_token', $token)
            ->orWhere('booking_code', $token)
            ->with(['customer', 'outlet', 'stylist', 'items.service'])
            ->firstOrFail();

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'required|string|min:5|max:1200',
            'highlights' => 'nullable|array|max:6',
            'highlights.*' => 'string|max:60',
        ], [
            'rating.required' => 'Silakan pilih rating bintang 1 sampai 5 terlebih dahulu.',
            'review.required' => 'Mohon tulis pengalaman atau testimoni singkat Anda.',
            'review.min' => 'Testimoni minimal 5 karakter.',
        ]);

        $reviewBody = trim($validated['review']);
        $highlights = array_values(array_filter(array_map('trim', $validated['highlights'] ?? [])));
        if (!empty($highlights) && !str_contains($reviewBody, '[')) {
            $reviewBody .= "\n\nKeunggulan: " . implode(' • ', $highlights);
        }

        Review::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'customer_id' => $booking->customer_id,
                'outlet_id' => $booking->outlet_id,
                'stylist_id' => $booking->stylist_id,
                'rating' => (int) $validated['rating'],
                'review' => $reviewBody,
                'status' => 'approved', // Auto-sync directly to MORE Hair Studio website & stylist profile
            ]
        );

        // Recalculate Hair Stylist average rating automatically
        if ($booking->stylist_id) {
            $avgRating = Review::where('stylist_id', $booking->stylist_id)
                ->where('status', 'approved')
                ->avg('rating');

            if ($avgRating !== null) {
                Stylist::where('id', $booking->stylist_id)->update([
                    'rating' => round((float) $avgRating, 1),
                ]);
            }
        }

        return redirect()
            ->route('review.show', ['token' => $booking->booking_token ?: $booking->booking_code])
            ->with('review_submitted', true);
    }
}
