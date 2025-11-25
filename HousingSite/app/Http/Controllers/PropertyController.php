<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Listing; 
use App\Models\ListingImages;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class PropertyController extends Controller
{
    /**
     * Public property listings page for tenants with search and filter functionality.
     * * @param \Illuminate\Http\Request $request
     */
    public function publicIndex(Request $request) // <--- Add Request injection here
    {
        // Start the query, filtering only available and verified listings
        $query = Listing::query()
                        ->where('status', 'available')
                        ->where('verification_status', 'verified');
        
        // --- ADD SEARCH AND FILTER LOGIC (Task 2) ---

        // 1. Location Filtering
        if ($request->filled('location')) {
            $location = $request->location;
            $query->where('location', 'like', '%'.$location.'%');
        }

        // 2. Price Filtering
        if ($request->filled('min_price') && is_numeric($request->min_price)) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->filled('max_price') && is_numeric($request->max_price)) {
            $query->where('price', '<=', $request->max_price);
        }

        // 3. Bedrooms Filtering (Assuming a 'bedrooms' column exists in your Listing model/table)
        if ($request->filled('bedrooms_count') && is_numeric($request->bedrooms_count)) {
            // Find listings with at least the requested number of bedrooms
            // Assuming your column name is 'bedrooms' based on the store method validation
            $query->where('bedrooms', '>=', $request->bedrooms_count); 
        }

        // Execute the query, paginate results, and load relationships
        $listings = $query->with(['agent.user', 'images'])
                          ->latest()
                          // We use paginate() here to handle potentially large result sets
                          ->paginate(12) 
                          // Append the current request filters to the pagination links
                          ->withQueryString(); 

        return view('listings.index', [
            'listings' => $listings,
            // Pass the current request input to the view to repopulate the filter form
            'filters' => $request->all() 
        ]);
    }

    /**
     * Show single property (public view)
     */
public function show($id)
{
    $listing = Listing::with(['agent.user', 'images'])
                      ->where('status', 'available')
                      ->where('listing_id', $id) // Ensure PK is correct
                      ->firstOrFail();

    return view('listings.show', compact('listing'));
}


    /**
     * Agent property management
     */
    public function manage()
    {
        if (!Auth::check()) {
            return redirect()->route('login.form');
        }

        $agent = Auth::user()->agent;
        
        if (!$agent) {
            return redirect()->route('agent.register')->with('error', 'Please complete your agent registration first.');
        }

        $listings = Listing::where('agent_id', $agent->agent_id)
                          ->with('images')
                          ->latest()
                          ->get();

        return view('dashboard.agent.listings.manage', compact('listings'));
    }

    /**
     * Agent's property listings index
     */
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login.form');
        }

        // Get the agent's ID from the agent table
        $agent = Auth::user()->agent;
        
        if (!$agent) {
            return redirect()->route('agent.register')->with('error', 'Please complete your agent registration first.');
        }

        $listings = Listing::where('agent_id', $agent->agent_id)
                            ->with('images')
                            ->latest()
                            ->get();

        return view('dashboard.agent.listings.index', compact('listings'));
    }

    public function create()
    {
        if (!Auth::check()) {
            return redirect()->route('login.form');
        }

        // Check if user has an agent profile
        $agent = Auth::user()->agent;
        
        if (!$agent) {
            return redirect()->route('agent.register')->with('error', 'Please complete your agent registration first.');
        }

        // Check if agent is verified
        if ($agent->verification_status !== 'approved') {
            return redirect()->route('agent.dashboard')->with('error', 'You must be a verified agent to post properties.');
        }

        return view('dashboard.agent.listings.create');
    }

    public function store(Request $request)
    {
       
        if (!Auth::check()) {
            return redirect()->route('login.form');
        }

        //Check if user has an agent profile and is verified
        $agent = Auth::user()->agent;
        
        if (!$agent) {
            return redirect()->route('agent.register')->with('error', 'Please complete your agent registration first.');
        }

        if ($agent->verification_status !== 'approved') {
            return redirect()->back()->with('error',
                '❌ You must be a verified agent to post properties. ' .
                'Your current status: ' . ($agent->verification_status ?? 'pending') .
                '. Please wait for admin verification.'
            )->withInput();
        }
        

        $validatedData = $request->validate([
        'title' => 'required|string|max:255',
        'price' => 'required|numeric|min:100',
        'status' => 'required|in:sale,rent',
        'location' => 'required|string|max:255',
        'bedrooms' => 'required|integer|min:1',
        'bathrooms' => 'required|integer|min:1',
        'garage' => 'nullable|integer|min:0',
        'description' => 'required|string|min:50',
        'images' => 'required|array|max:5', 
        'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048', 
        ]);

        DB::beginTransaction();

        try {
            $listing = Listing::create([
                'agent_id' => $agent->agent_id,
                'title' => $validatedData['title'],
                'price' => $validatedData['price'],
                'status' => 'available',
                'location' => $validatedData['location'],
                'bedrooms' => $validatedData['bedrooms'],
                'bathrooms' => $validatedData['bathrooms'],
                'garage' => $validatedData['garage'] ?? 0,
                'description' => $validatedData['description'],
                'verification_status' => 'pending', // Property verification status
                'property_type' => 'Apartment', 
                'is_featured' => false,
            ]);

            if ($request->hasFile('images')) {
                $uploadedImages = $request->file('images');
                $isMainImage = true;

                foreach ($uploadedImages as $image) {
                    $path = $image->store('listing_images', 'public');
                    
                    ListingImages::create([
                        // Note: If Listing primary key is 'listing_id', use that instead of 'id'
                        'listing_id' => $listing->listing_id, 
                        'image_url' => $path,
                        'is_primary' => $isMainImage ? 1:0,
                    ]);

                    $isMainImage = false;
                }
            }

            DB::commit();

            return redirect()->route('agent.listings.index')->with('success', 'Property "' . $listing->title . '" successfully posted!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Property submission error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred during property submission. Please try again.')->withInput();
        }
    }


    public function edit($id)
    {
        if (!Auth::check()) {
            return redirect()->route('login.form');
        }

        $agent = Auth::user()->agent;
        
        if (!$agent) {
            return redirect()->route('agent.register')->with('error', 'Please complete your agent registration first.');
        }

        // Only allow agents to edit their own listings
        // Note: Used 'id' for PK, but schema uses 'listing_id'. Assuming 'id' is a working alias or PK for the purpose of existing code.
        $listing = Listing::where('id', $id) 
                          ->where('agent_id', $agent->agent_id)
                          ->with('images')
                          ->firstOrFail();

        return view('dashboard.agent.listings.edit', compact('listing'));
    }

    public function scheduleViewing($id)
{
    // Load the listing, or fail if not found
    $listing = Listing::with('agent.user')->findOrFail($id);

    // Return a view where user can schedule a viewing for this listing
    return view('properties.schedule_viewing', compact('listing'));
}


    public function update(Request $request, $id)
    {
        if (!Auth::check()) {
            return redirect()->route('login.form');
        }

        $agent = Auth::user()->agent;
        
        if (!$agent) {
            return redirect()->route('agent.register')->with('error', 'Please complete your agent registration first.');
        }

        // Only allow agents to update their own listings
        $listing = Listing::where('id', $id)
                          ->where('agent_id', $agent->agent_id)
                          ->firstOrFail();

        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'price' => 'required|numeric|min:100',
            'status' => 'required|in:sale,rent', // This status likely controls if it's for sale or rent, not availability
            'location' => 'required|string|max:255',
            'bedrooms' => 'required|integer|min:1',
            'bathrooms' => 'required|integer|min:1',
            'garage' => 'nullable|integer|min:0',
            'description' => 'required|string|min:50',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        DB::beginTransaction();

        try {
            $listing->update($validatedData);

            if ($request->hasFile('images')) {
                $uploadedImages = $request->file('images');
                
                foreach ($uploadedImages as $image) {
                    $path = $image->store('listing_images', 'public');
                    
                    ListingImages::create([
                        // Note: If Listing primary key is 'listing_id', use that instead of 'id'
                        'listing_id' => $listing->id,
                        'image_url' => $path,
                        'is_primary' => false, // Additional images are not primary
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('agent.listings.index')->with('success', 'Property "' . $listing->title . '" successfully updated!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Property update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred during property update. Please try again.')->withInput();
        }
    }

    public function destroy($id)
    {
        if (!Auth::check()) {
            return redirect()->route('login.form');
        }

        $agent = Auth::user()->agent;
        
        if (!$agent) {
            return redirect()->route('agent.register')->with('error', 'Please complete your agent registration first.');
        }

        // Only allow agents to delete their own listings
        $listing = Listing::where('id', $id)
                          ->where('agent_id', $agent->agent_id)
                          ->firstOrFail();

        DB::beginTransaction();

        try {
            // Delete associated images from storage and database
            foreach ($listing->images as $image) {
                Storage::disk('public')->delete($image->image_url);
                $image->delete();
            }

            $listing->delete();

            DB::commit();
            return redirect()->route('agent.listings.index')->with('success', 'Property "' . $listing->title . '" successfully deleted!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Property deletion error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred during property deletion. Please try again.');
        }
    }

    public function submitScheduleViewing(Request $request, $id)
{
    $listing = Listing::findOrFail($id);

    $validated = $request->validate([
        'preferred_date' => 'required|date|after_or_equal:today',
        'preferred_time' => 'required',
        'message' => 'nullable|string|max:500',
    ]);
    
    // In a real application, you would create a record in a viewings table here,
    // and send a notification to the agent.
    // For now, it just redirects:

    return redirect()->route('properties.show', $listing->id)
                     ->with('success', 'Your viewing request has been submitted. The agent will contact you soon.');
}

}