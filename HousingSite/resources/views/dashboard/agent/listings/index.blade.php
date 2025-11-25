@extends('layouts.agent')

@section('title', 'My Listings - CasaAmor')

@section('content')
<div class="container-fluid py-4">
    <!-- Success Message -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mt-3 border-0 shadow-sm">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-2"></i>
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 fw-bold"><i class="fas fa-list me-2"></i>My Listings</h1>
            <p class="text-muted">Manage all your property listings</p>
        </div>
        <a href="{{ route('agent.listings.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Add New Listing
        </a>
    </div>

    <!-- Listings Grid -->
    <div class="row">
        @forelse($listings as $listing)
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="position-relative">
                        <img src="{{ $listing->images->first()->image_url ?? 'https://via.placeholder.com/300x200' }}" 
                             class="card-img-top" alt="{{ $listing->title }}" style="height: 200px; object-fit: cover;">
                        <div class="position-absolute top-0 end-0 m-2">
                            <span class="badge bg-{{ $listing->status === 'available' ? 'success' : ($listing->status === 'booked' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($listing->status) }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <h5 class="card-title">{{ $listing->title }}</h5>
                        <p class="card-text text-muted">
                            <i class="fas fa-map-marker-alt"></i> {{ $listing->location }}
                        </p>
                        <div class="mb-2">
                            <strong class="text-primary">KES {{ number_format($listing->price) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">
                                @if($listing->bedrooms)
                                    <i class="fas fa-bed"></i> {{ $listing->bedrooms }} bed
                                @endif
                                @if($listing->bathrooms)
                                    <i class="fas fa-bath ms-2"></i> {{ $listing->bathrooms }} bath
                                @endif
                            </small>
                        </div>
                        <small class="text-muted">
                            Created: {{ $listing->created_at->format('M d, Y') }}
                        </small>
                    </div>
                    
                    <div class="card-footer bg-transparent">
                        <div class="btn-group w-100">
                            <a href="{{ route('agent.listings.edit', $listing->listing_id) }}" 
                               class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="{{ route('properties.show', $listing->listing_id) }}" 
                               class="btn btn-outline-info btn-sm">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <form action="{{ route('agent.listings.destroy', $listing->listing_id) }}" 
                                  method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm" 
                                        onclick="return confirm('Are you sure you want to delete this listing?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 text-center py-5">
                    <div class="card-body">
                        <i class="fas fa-home fa-4x text-muted mb-3"></i>
                        <h3 class="fw-bold">No Listings Yet</h3>
                        <p class="text-muted mb-4">Start by creating your first property listing.</p>
                        <a href="{{ route('agent.listings.create') }}" class="btn btn-primary btn-lg px-4">
                            <i class="fas fa-plus me-2"></i>Create First Listing
                        </a>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($listings->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $listings->links() }}
        </div>
    @endif
</div>
@endsection