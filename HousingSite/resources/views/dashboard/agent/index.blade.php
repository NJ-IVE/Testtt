@extends('layouts.app')

@section('title', 'Agent Dashboard - CasaAmor')

@section('styles')
<style>
    :root {
        --primary-teal: #00bfa5;
        --dark-teal: #009688;
        --light-teal: #c0f4f1;
        --gradient-teal: linear-gradient(135deg, #00c9a7, #92fe9d);
    }
    
    .bg-primary { 
        background: var(--gradient-teal) !important; 
    }
    
    .btn-primary { 
        background: var(--gradient-teal);
        border: none;
        border-radius: 25px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-primary:hover {
        background: linear-gradient(135deg, #00897b, #00a896);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 150, 136, 0.3);
    }
    
    .btn-outline-primary {
        border: 2px solid var(--primary-teal);
        color: var(--primary-teal);
        border-radius: 25px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-outline-primary:hover {
        background: var(--primary-teal);
        color: white;
        transform: translateY(-2px);
    }
    
    .card {
        border: none;
        border-radius: 20px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 35px rgba(0, 0, 0, 0.15);
    }
    
    .text-primary { color: var(--primary-teal) !important; }
    .text-teal { color: var(--primary-teal) !important; }
    
    .badge.bg-primary { background: var(--gradient-teal) !important; }
    
    .navbar-brand { 
        font-weight: 700;
        font-family: 'Poppins', sans-serif;
    }
    
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #c0f4f1, #a8edea);
        min-height: 100vh;
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Success Message -->
    @if(session('success'))
    @if(session('notification'))
    <div class="alert alert-info alert-dismissible fade show mt-3 border-0 shadow-sm">
        <div class="d-flex align-items-center">
            <i class="fas fa-bell me-2"></i>
            <span>{{ session('notification') }}</span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    </div>
@endif

        <div class="alert alert-success alert-dismissible fade show mt-3 border-0 shadow-sm">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-2"></i>
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif
    @if($agent && $agent->verification_status === 'pending')
    <div class="alert alert-warning alert-dismissible fade show mt-3 border-0 shadow-sm">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <span>Your account is currently pending verification. You cannot add or manage listings until verified.</span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    </div>
@endif

    @if($agent && $agent->verification_status === 'verified' && session('verified_notification'))
    <div class="alert alert-success alert-dismissible fade show mt-3 border-0 shadow-sm">
        <div class="d-flex align-items-center">
            <i class="fas fa-check-circle me-2"></i>
            <span>Your account has been successfully verified! You can now add and manage listings.</span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    </div>
@endif


    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 fw-bold"><i class="fas fa-tachometer-alt me-2"></i>Agent Dashboard</h1>
            <p class="text-muted">Welcome back, {{ Auth::user()->name }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('agent.listings.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Post Property
            </a>
            <a href="{{ route('agent.profile') }}" class="btn btn-outline-primary">
                <i class="fas fa-user me-1"></i>Profile
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row">
        <!-- Agent Status -->
        <div class="col-md-3 mb-4">
            <div class="card border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="card-title text-muted mb-2">Agent Status</h6>
                            <h4 class="mb-0">
                                <span class="badge bg-{{ $agent && $agent->verification_status === 'verified' ? 'primary' : 'warning' }} px-3 py-2">
                                    {{ $agent ? ucfirst($agent->verification_status) : 'Not Registered' }}
                                </span>
                            </h4>
                        </div>
                        <div class="text-teal">
                            <i class="fas fa-id-card fa-2x"></i>
                        </div>
                    </div>
                    @if($agent && $agent->verification_status === 'pending')
                    <p class="text-muted small mt-2 mb-0">Under review</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Total Listings -->
        <div class="col-md-3 mb-4">
            <div class="card border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="card-title text-muted mb-2">Total Listings</h6>
                            <h2 class="mb-0 fw-bold">{{ $listings ? $listings->count() : 0 }}</h2>
                        </div>
                        <div class="text-success">
                            <i class="fas fa-home fa-2x"></i>
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">All properties</p>
                </div>
            </div>
        </div>

        <!-- Available Listings -->
        <div class="col-md-3 mb-4">
            <div class="card border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="card-title text-muted mb-2">Available</h6>
                            <h2 class="mb-0 fw-bold">
                                {{ $listings ? $listings->where('status', 'available')->count() : 0 }}
                            </h2>
                        </div>
                        <div class="text-info">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Ready for tenants</p>
                </div>
            </div>
        </div>

        <!-- Pending Verification -->
        <div class="col-md-3 mb-4">
            <div class="card border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="card-title text-muted mb-2">Pending</h6>
                            <h2 class="mb-0 fw-bold">
                                {{ $listings ? $listings->where('verification_status', 'pending')->count() : 0 }}
                            </h2>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Under review</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Listings -->
    @if($listings && $listings->count() > 0)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0">
                <div class="card-header bg-white border-0 pb-0">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Recent Listings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Property</th>
                                    <th>Location</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Verification</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($listings as $listing)
                                <tr>
                                    <td>
                                        <strong>{{ $listing->title }}</strong>
                                        <br>
                                        <small class="text-muted">{{ $listing->bedrooms }} bed • {{ $listing->bathrooms }} bath</small>
                                    </td>
                                    <td>{{ $listing->location }}</td>
                                    <td class="fw-bold">KSh {{ number_format($listing->price) }}</td>
                                    <td>
                                        <span class="badge bg-{{ $listing->status === 'available' ? 'success' : 'secondary' }}">
                                            {{ ucfirst($listing->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $listing->verification_status === 'verified' ? 'primary' : 'warning' }}">
                                            {{ ucfirst($listing->verification_status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('agent.listings.show', $listing->listing_id) }}" class="btn btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('agent.listings.edit', $listing->listing_id) }}" class="btn btn-outline-secondary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
    <!-- Empty State -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border-0 text-center py-5">
                <div class="card-body">
                    <i class="fas fa-home fa-4x text-muted mb-3"></i>
                    <h3 class="fw-bold">Welcome to your Agent Dashboard!</h3>
                    <p class="text-muted mb-4">You haven't posted any properties yet. Start by posting your first property listing.</p>
                    <a href="{{ route('agent.listings.create') }}" class="btn btn-primary btn-lg px-4">
                        <i class="fas fa-plus me-2"></i>Post Your First Property
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection