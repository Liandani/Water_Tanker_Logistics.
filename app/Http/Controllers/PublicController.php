<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\TariffSetting;
use App\Models\Vehicle;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        $tariff = TariffSetting::current();
        $vehicles = Vehicle::where('status', 'Ready')->take(4)->get();
        $recentReviews = Review::with(['customer', 'driver.user'])
            ->where(function ($q): void {
                $q->where('is_featured', true)->orWhere('driver_rating', '>=', 4);
            })
            ->latest()
            ->take(4)
            ->get();

        return view('welcome', compact('tariff', 'vehicles', 'recentReviews'));
    }
}
