<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Rating;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RatingController extends Controller
{
    public function index(Request $request): View
    {
        $this->syncMissingReviewsFromRatings();

        $query = Review::with([
            'order.customer',
            'order.activeAssignment.vehicle',
            'driver.user',
        ])->latest();

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('rating')) {
            $query->where('driver_rating', $request->rating);
        }

        $reviews = $query->paginate(15)->withQueryString();

        $avgRating = round((float) Review::avg('driver_rating'), 1) ?: 5.0;
        $avgAppSatisfaction = round((float) Review::avg('app_satisfaction'), 1) ?: 5.0;
        $totalReviews = Review::count();
        $fiveStarCount = Review::where('driver_rating', 5)->count();
        $recommendCount = Review::where('recommend_app', true)->count();
        $recommendRate = $totalReviews > 0 ? (int) round(($recommendCount / $totalReviews) * 100) : 100;

        $drivers = Driver::with('user')
            ->where('verification_status', 'verified')
            ->get();

        $driverEvaluations = Driver::with('user')
            ->whereHas('reviews')
            ->withCount('reviews')
            ->withAvg('reviews', 'driver_rating')
            ->get()
            ->sortByDesc('reviews_avg_driver_rating')
            ->values();

        return view('admin.ratings.index', compact(
            'reviews',
            'avgRating',
            'avgAppSatisfaction',
            'totalReviews',
            'fiveStarCount',
            'recommendRate',
            'drivers',
            'driverEvaluations'
        ));
    }

    public function evaluate(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $review->update([
            'admin_notes' => $validated['admin_notes'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $driverName = $review->driver?->user?->name ?? 'Driver #'.$review->driver_id;
        $orderNum = $review->order?->order_number ?? '-';

        ActivityLog::log(
            'DRIVER_EVALUATED',
            "Admin/Owner menyimpan catatan evaluasi untuk driver {$driverName} (Order {$orderNum})."
        );

        return back()->with('success', "Evaluasi kinerja driver {$driverName} berhasil disimpan.");
    }

    /**
     * Backfill any legacy ratings that do not yet have a corresponding review row.
     */
    private function syncMissingReviewsFromRatings(): void
    {
        $missingRatings = Rating::whereNotIn('order_id', Review::select('order_id'))->get();

        foreach ($missingRatings as $rating) {
            Review::create([
                'order_id' => $rating->order_id,
                'customer_id' => $rating->customer_id,
                'driver_id' => $rating->driver_id,
                'driver_rating' => $rating->rating,
                'app_satisfaction' => $rating->rating,
                'ease_of_use' => 'Mudah',
                'service_speed' => 'Cepat',
                'recommend_app' => $rating->rating >= 4,
                'review' => $rating->review,
                'is_featured' => $rating->rating >= 4,
            ]);
        }
    }
}
