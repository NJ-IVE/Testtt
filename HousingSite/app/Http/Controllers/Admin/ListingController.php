<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ListingController extends Controller
{
    /**
     * Display a listing of the properties for admin.
     */
    public function index()
    {
         try {
            // Get listings with agent info and booking count
            $listings = Listing::with(['agent.user'])
                ->withCount('bookings') // This adds a 'bookings_count' property
                ->latest()
                ->get();

            return view('dashboard.admin.listings.index', compact('listings'));
            
        } catch (\Exception $e) {
            Log::error('Admin listings error: ' . $e->getMessage());
            return view('dashboard.admin.listings.index')->with('listings', []);
        }
    }

    /**
     * Display the specified listing for admin.
     */
   public function show(Listing $listing)
    {
    try {
        $listing->load(['agent.user', 'images', 'bookings']);
        return view('dashboard.admin.listings.show', compact('listing'));
    } catch (\Exception $e) {
        Log::error('Admin listing show error: ' . $e->getMessage());
        return redirect()->route('admin.listings.index')
            ->with('error', 'Listing not found.');
    }
}

}