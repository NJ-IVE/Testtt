<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth; 
use App\Http\Controllers\ReportController;
use App\Models\User;    
use App\Models\Agent;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Admin\UserController;

// --- Public Routes ---
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Authentication Routes
Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Password reset routes (to fix 'password.request' error)
Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::get('/reset-password/{token}', function ($token) {
    return view('auth.reset-password', ['token' => $token]);
})->name('password.reset');

// Session debugging route
Route::get('/check-session', function() {
    return response()->json([
        'authenticated' => Auth::check(),
        'user_id' => Auth::id(),
        'user_email' => Auth::check() ? Auth::user()->email : null,
        'session_id' => session()->getId(),
        'session_data' => array_keys(session()->all())
    ]);
});

// Agent Registration (Public)
Route::get('/agent/register', [AgentController::class, 'create'])->name('agent.register');
Route::post('/agent/register', [AgentController::class, 'store'])->name('agent.store');

// Public Property Routes
Route::get('/properties', [PropertyController::class, 'publicIndex'])->name('properties.index');
Route::get('/properties/{id}', [PropertyController::class, 'show'])->name('properties.show');

// Schedule Viewing Route
Route::get('/properties/{id}/schedule-viewing', [PropertyController::class, 'scheduleViewing'])->name('properties.schedule_viewing');
Route::post('/properties/{id}/schedule-viewing', [PropertyController::class, 'submitScheduleViewing'])->name('properties.schedule_viewing_submit');

// Public Agent Profiles
Route::get('/agents', [AgentController::class, 'publicIndex'])->name('agents.index');
Route::get('/agents/{id}', [AgentController::class, 'publicShow'])->name('agents.show');

// --- Agent Routes ---
Route::prefix('agent')->name('agent.')->middleware(['auth'])->group(function () {
    // Agent Dashboard
    Route::get('/dashboard', [AgentController::class, 'dashboard'])->name('dashboard');
    
    // Agent Profile Management
    Route::get('/profile', [AgentController::class, 'profile'])->name('profile');
    Route::get('/profile/complete', [AgentController::class, 'showCompleteProfile'])->name('profile.complete');
    Route::post('/profile/complete', [AgentController::class, 'completeProfile'])->name('profile.store');
    
    // Agent Property Management
    Route::get('/properties/create', [PropertyController::class, 'create'])->name('listings.create');
    Route::post('/properties', [PropertyController::class, 'store'])->name('listings.store');
    Route::get('/properties', [PropertyController::class, 'index'])->name('listings.index');
    Route::get('/properties/{id}', [PropertyController::class, 'show'])->name('listings.show');
    Route::get('/properties/{id}/edit', [PropertyController::class, 'edit'])->name('listings.edit');
    Route::put('/properties/{id}', [PropertyController::class, 'update'])->name('listings.update');
    Route::delete('/properties/{id}', [PropertyController::class, 'destroy'])->name('listings.destroy');
    
    // Agent Listings Management
    Route::get('/listings/manage', [PropertyController::class, 'manage'])->name('listings.manage');
});

// ✅ USE THE ACTUAL CONTROLLER:
Route::prefix('admin')->name('admin.')->middleware(['auth', 'is_admin'])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Use the actual Admin AgentController
    Route::get('/agents', [App\Http\Controllers\Admin\AgentController::class, 'index'])->name('agents.index');
    Route::get('/agents/{agent}', [App\Http\Controllers\Admin\AgentController::class, 'show'])->name('agents.show');
    Route::post('/agents/{agent}/review', [App\Http\Controllers\Admin\AgentController::class, 'review'])->name('agents.review');
    Route::post('/agents/{agent}/blacklist', [App\Http\Controllers\Admin\AgentController::class, 'blacklist'])->name('agents.blacklist');

    // Admin Listings Management
    Route::get('/listings', [App\Http\Controllers\Admin\ListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/{listing}', [App\Http\Controllers\Admin\ListingController::class, 'show'])->name('listings.show');

    // ✅ ADD USERS ROUTE INSIDE THE ADMIN GROUP:
    Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
});

// --- Tenant/User Routes ---
Route::prefix('user')->name('user.')->middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard.user');
    })->name('dashboard');
});

// Debug routes for agent registration testing
Route::get('/test-agent-create', function() {
    try {
        Log::info('=== MANUAL AGENT CREATION TEST ===');
        
        // First, create a test user if none exists
        $user = \App\Models\User::where('email', 'test@agent.com')->first();
        
        if (!$user) {
            $user = \App\Models\User::create([
                'name' => 'Test Agent',
                'email' => 'test@agent.com',
                'phone' => '+254700000000',
                'password_hash' => \Illuminate\Support\Facades\Hash::make('password123'),
                'role' => 'tenant'
            ]);
            Log::info('✅ Test user created', ['user_id' => $user->user_id]);
        }

        // Now create agent profile
        $agent = \App\Models\Agent::create([
            'user_id' => $user->user_id,
            'id_number' => 'TEST123456',
            'kra_pin' => 'TESTPIN123',
            'verification_status' => 'pending'
        ]);

        Log::info('✅ Agent profile created', ['agent_id' => $agent->agent_id]);

        // Update user role
        $user->role = 'agent';
        $user->save();
        Log::info('✅ User role updated to agent');

        return "✅ Manual agent creation SUCCESS! User ID: {$user->user_id}, Agent ID: {$agent->agent_id}";

    } catch (\Exception $e) {
        Log::error('❌ Manual agent creation failed: ' . $e->getMessage());
        return "❌ Error: " . $e->getMessage();
    }
});

// Check agents table structure
Route::get('/check-agents-table', function() {
    try {
        $columns = DB::select('DESCRIBE agents');
        return response()->json([
            'status' => 'success',
            'columns' => $columns
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
});

// Test routes
Route::get('/test-db', function () {
    try {
        $users = \App\Models\User::count();
        $agents = \App\Models\Agent::count();
        $listings = \App\Models\Listing::count();
        
        return response()->json([
            'status' => 'success',
            'users' => $users,
            'agents' => $agents,
            'listings' => $listings,
            'test_agent' => \App\Models\Agent::with('user')->first(),
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
});

Route::get('/test-routes', function () {
    return "Routes are working!";
});

// === DEBUG ROUTES FOR MIDDLEWARE ISSUE ===
Route::get('/debug-middleware', function() {
    $middleware = app('router')->getMiddleware();
    
    // Check if AdminMiddleware class exists
    $classExists = class_exists(\App\Http\Middleware\AdminMiddleware::class);
    
    // Check file existence
    $filePath = app_path('Http/Middleware/AdminMiddleware.php');
    $fileExists = file_exists($filePath);
    
    return response()->json([
        'admin_middleware_registered' => isset($middleware['admin']),
        'admin_middleware_class' => $middleware['admin'] ?? 'Not found',
        'admin_middleware_class_exists' => $classExists,
        'admin_middleware_file_exists' => $fileExists,
        'admin_middleware_file_path' => $filePath,
        'all_registered_middleware' => array_keys($middleware)
    ]);
});

// Search implementation
// This route defines the 'properties.index' name required by the search form.
Route::get('/properties', [PropertyController::class, 'publicIndex'])->name('public.properties.index'); 

// If you have a dedicated route for the show method, ensure it is also defined, 
// using the same naming convention:
Route::get('/properties/{id}', [PropertyController::class, 'show'])->name('properties.show');

// Test route with full middleware class name
Route::get('/admin/test-full-class', function () {
    return "Admin middleware working with full class name! User role: " . (Auth::check() ? Auth::user()->role : 'Not logged in');
})->middleware(['auth', \App\Http\Middleware\AdminMiddleware::class]);


// Test route without admin middleware
Route::get('/admin/test-auth-only', function () {
    return "Auth middleware works! User role: " . (Auth::check() ? Auth::user()->role : 'Not logged in');
})->middleware('auth');

// Add this temporary route to check user role
Route::get('/check-user-role', function() {
    $user = Auth::user();
    return response()->json([
        'user_id' => $user->user_id,
        'email' => $user->email,
        'role' => $user->role,
        'is_admin' => $user->role === 'admin'
    ]);
})->middleware('auth');

// Review submission route using ReviewController
Route::post('/review', [ReviewController::class, 'store'])->name('reviews.store')->middleware('auth');

// ⬇️ THIS IS THE FIXED BLOCK ⬇️
Route::middleware(['auth'])->group(function () {
    // Tenant dashboard: show agents
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    
    // Agent dashboard: show tenants (FIXED NAME HERE)
    Route::get('/chat/agents', [ChatController::class, 'agentIndex'])->name('chat.agent.index');

    // Chat with a specific user
    Route::get('/chat/{userId}', [ChatController::class, 'show'])->name('chat.show');

    // Send message
    Route::post('/chat/{receiverId}', [ChatController::class, 'store'])->name('chat.store');
});

// Report Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
    
    // Admin report management
    Route::middleware(['is_admin'])->group(function () {
        Route::post('/reports/{report}/status', [ReportController::class, 'updateStatus'])->name('reports.updateStatus');
    });
});

// --- Tenant/User Routes ---
Route::prefix('user')->name('user.')->middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard.user');
    })->name('dashboard');
    
    // ✅ ADD THESE PROFILE ROUTES:
    Route::get('/profile/edit', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/update', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
});

// Add to routes/web.php
Route::get('/test-aiven-connection', function() {
    try {
        DB::connection()->getPdo();
        $tables = DB::select('SHOW TABLES');
        
        return response()->json([
            'status' => 'success',
            'message' => '✅ Connected to Aiven MySQL successfully!',
            'database' => DB::connection()->getDatabaseName(),
            'tables_count' => count($tables),
            'tables' => array_column($tables, 'Tables_in_' . env('DB_DATABASE'))
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => '❌ Could not connect to database: ' . $e->getMessage()
        ]);
    }
});

// Agent Routes (Redundant - likely safe to remove if covered above, but kept as requested)
Route::prefix('agent')->name('agent.')->middleware(['auth'])->group(function () {
    // Agent Dashboard
    Route::get('/dashboard', [AgentController::class, 'dashboard'])->name('dashboard');
    
    // Agent Listings Management
    Route::get('/listings', [PropertyController::class, 'index'])->name('listings.index');
    Route::get('/listings/create', [PropertyController::class, 'create'])->name('listings.create');
    Route::post('/listings', [PropertyController::class, 'store'])->name('listings.store');
    Route::get('/listings/{id}/edit', [PropertyController::class, 'edit'])->name('listings.edit');
    Route::put('/listings/{id}', [PropertyController::class, 'update'])->name('listings.update');
    Route::delete('/listings/{id}', [PropertyController::class, 'destroy'])->name('listings.destroy');
});

Route::get('/test-db', function() {
    try {
        DB::connection()->getPdo();
        return response()->json([
            'status' => 'success', 
            'message' => '✅ MySQL connected successfully!',
            'database' => DB::connection()->getDatabaseName()
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => '❌ MySQL connection failed: ' . $e->getMessage(),
            'solution' => 'Check Aiven SSL configuration'
        ], 500);
    }
});