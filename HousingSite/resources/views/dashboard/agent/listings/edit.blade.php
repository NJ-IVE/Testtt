@extends('layouts.agent')

@section('title', 'Edit Listing - CasaAmor')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-1 fw-bold"><i class="fas fa-edit me-2"></i>Edit Listing</h1>
                    <p class="text-muted">Update your property details</p>
                </div>
                <a href="{{ route('agent.listings.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Listings
                </a>
            </div>

            <!-- Edit Form -->
            <form action="{{ route('agent.listings.update', $listing->listing_id) }}" method="POST">
                @csrf
                @method('PUT')
                
                <!-- Basic Information -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle text-primary me-2"></i>Basic Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Property Title *</label>
                                    <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                           id="title" name="title" 
                                           value="{{ old('title', $listing->title) }}" 
                                           placeholder="e.g., Beautiful 3-Bedroom Apartment in Kilimani" required>
                                    @error('title')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="property_type" class="form-label">Property Type *</label>
                                    <select class="form-control @error('property_type') is-invalid @enderror" 
                                            id="property_type" name="property_type" required>
                                        <option value="">Select Type</option>
                                        <option value="apartment" {{ old('property_type', $listing->property_type) == 'apartment' ? 'selected' : '' }}>Apartment</option>
                                        <option value="house" {{ old('property_type', $listing->property_type) == 'house' ? 'selected' : '' }}>House</option>
                                        <option value="studio" {{ old('property_type', $listing->property_type) == 'studio' ? 'selected' : '' }}>Studio</option>
                                    </select>
                                    @error('property_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" name="description" rows="4" 
                                      placeholder="Describe the property features, amenities, and unique selling points..." required>{{ old('description', $listing->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Location Details -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-map-marker-alt text-primary me-2"></i>Location Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="location" class="form-label">Full Address *</label>
                            <input type="text" class="form-control @error('location') is-invalid @enderror" 
                                   id="location" name="location" 
                                   value="{{ old('location', $listing->location) }}" 
                                   placeholder="e.g., Kilimani, Nairobi" required>
                            @error('location')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Property Specifications -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-ruler-combined text-primary me-2"></i>Property Specifications</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="bedrooms" class="form-label">Bedrooms</label>
                                    <select class="form-control @error('bedrooms') is-invalid @enderror" 
                                            id="bedrooms" name="bedrooms">
                                        <option value="">Select</option>
                                        @for($i = 1; $i <= 10; $i++)
                                            <option value="{{ $i }}" {{ old('bedrooms', $listing->bedrooms) == $i ? 'selected' : '' }}>{{ $i }}</option>
                                        @endfor
                                    </select>
                                    @error('bedrooms')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="bathrooms" class="form-label">Bathrooms</label>
                                    <select class="form-control @error('bathrooms') is-invalid @enderror" 
                                            id="bathrooms" name="bathrooms">
                                        <option value="">Select</option>
                                        @for($i = 1; $i <= 10; $i++)
                                            <option value="{{ $i }}" {{ old('bathrooms', $listing->bathrooms) == $i ? 'selected' : '' }}>{{ $i }}</option>
                                        @endfor
                                    </select>
                                    @error('bathrooms')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="square_feet" class="form-label">Square Feet</label>
                                    <input type="number" class="form-control @error('square_feet') is-invalid @enderror" 
                                           id="square_feet" name="square_feet" 
                                           value="{{ old('square_feet', $listing->square_feet) }}" 
                                           placeholder="e.g., 1500">
                                    @error('square_feet')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pricing -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-tag text-primary me-2"></i>Pricing Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="price" class="form-label">Monthly Rent (KES) *</label>
                            <input type="number" class="form-control @error('price') is-invalid @enderror" 
                                   id="price" name="price" 
                                   value="{{ old('price', $listing->price) }}" 
                                   placeholder="e.g., 50000" required>
                            @error('price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-cog text-primary me-2"></i>Listing Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="status" class="form-label">Status *</label>
                            <select class="form-control @error('status') is-invalid @enderror" 
                                    id="status" name="status" required>
                                <option value="available" {{ old('status', $listing->status) == 'available' ? 'selected' : '' }}>Available</option>
                                <option value="booked" {{ old('status', $listing->status) == 'booked' ? 'selected' : '' }}>Booked</option>
                                <option value="occupied" {{ old('status', $listing->status) == 'occupied' ? 'selected' : '' }}>Occupied</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="d-flex justify-content-between align-items-center">
                    <a href="{{ route('agent.listings.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Update Listing
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection