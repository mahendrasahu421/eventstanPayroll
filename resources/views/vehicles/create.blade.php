@extends('layouts.app')

@section('title', $vehicle->exists ? 'Edit Vehicle' : 'Add Vehicle')

@section('content')
<div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-truck-front text-primary me-2"></i>{{ $vehicle->exists ? 'Edit Vehicle' : 'Add Vehicle' }}</h2>
    </div>
    <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $vehicle->exists ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" enctype="multipart/form-data" id="vehicleForm">
            @csrf
            @if($vehicle->exists)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Vehicle Code</label>
                    <input type="text" name="vehicle_code" class="form-control @error('vehicle_code') is-invalid @enderror" value="{{ old('vehicle_code', $vehicle->vehicle_code) }}">
                    @error('vehicle_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Plate Number <span class="text-danger">*</span></label>
                    <input type="text" name="plate_number" class="form-control @error('plate_number') is-invalid @enderror" value="{{ old('plate_number', $vehicle->plate_number) }}" required>
                    @error('plate_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Vehicle Name <span class="text-danger">*</span></label>
                    <input type="text" name="vehicle_name" class="form-control @error('vehicle_name') is-invalid @enderror" value="{{ old('vehicle_name', $vehicle->vehicle_name) }}" required>
                    @error('vehicle_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Vehicle Type</label>
                    <input type="text" name="vehicle_type" class="form-control @error('vehicle_type') is-invalid @enderror" value="{{ old('vehicle_type', $vehicle->vehicle_type) }}" placeholder="Bus, Van, Truck">
                    @error('vehicle_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Registration Expiry</label>
                    <input type="date" name="registration_expiry_date" class="form-control" value="{{ old('registration_expiry_date', $vehicle->registration_expiry_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Insurance Expiry</label>
                    <input type="date" name="insurance_expiry_date" class="form-control" value="{{ old('insurance_expiry_date', $vehicle->insurance_expiry_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Permit Expiry</label>
                    <input type="date" name="permit_expiry_date" class="form-control" value="{{ old('permit_expiry_date', $vehicle->permit_expiry_date?->format('Y-m-d')) }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Upload Registration Document</label>
                    <input type="file" name="registration_file" id="registrationFile"
                        class="form-control vehicle-document-input @error('registration_file') is-invalid @enderror"
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                    <div class="invalid-feedback vehicle-file-error" id="registrationFileError">
                        @error('registration_file'){{ $message }}@enderror
                    </div>
                    <small class="form-text text-muted">Allowed: PDF, JPG, JPEG, PNG. Max size: 2 MB.</small>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Upload Insurance Document</label>
                    <input type="file" name="insurance_file" id="insuranceFile"
                        class="form-control vehicle-document-input @error('insurance_file') is-invalid @enderror"
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                    <div class="invalid-feedback vehicle-file-error" id="insuranceFileError">
                        @error('insurance_file'){{ $message }}@enderror
                    </div>
                    <small class="form-text text-muted">Allowed: PDF, JPG, JPEG, PNG. Max size: 2 MB.</small>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $vehicle->notes) }}</textarea>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" {{ old('is_active', $vehicle->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="isActive">Active</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                @canany(['create', 'update'], $vehicle)
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Save Vehicle</button>
                    <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary">Cancel</a>
                @endcanany
            </div>

            @if($vehicle->exists)
                <hr class="my-4">

                <div class="row g-4">
                    <!-- Registration Documents -->
                    <div class="col-lg-6">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Registration</h5>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>File</th>
                                        <th>Expiry</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php($registrationDocs = $documents->where('document_type', 'registration')->values())

                                    @forelse($registrationDocs as $doc)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $doc->file_original_name ?? basename($doc->file_path) }}</div>
                                                <a class="btn btn-outline-secondary btn-sm" target="_blank" href="{{ Storage::disk('public')->url($doc->file_path) }}">
                                                    View/Download
                                                </a>
                                            </td>
                                            <td>{{ $doc->expiry_date?->format('d/m/Y') ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted py-4">No registration documents uploaded.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Insurance Documents -->
                    <div class="col-lg-6">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="mb-0"><i class="bi bi-file-earmark-medical me-2"></i>Insurance</h5>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>File</th>
                                        <th>Expiry</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php($insuranceDocs = $documents->where('document_type', 'insurance')->values())

                                    @forelse($insuranceDocs as $doc)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $doc->file_original_name ?? basename($doc->file_path) }}</div>
                                                <a class="btn btn-outline-secondary btn-sm" target="_blank" href="{{ Storage::disk('public')->url($doc->file_path) }}">
                                                    View/Download
                                                </a>
                                            </td>
                                            <td>{{ $doc->expiry_date?->format('d/m/Y') ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted py-4">No insurance documents uploaded.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('vehicleForm');
    const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
    const allowedMimeTypes = ['application/pdf', 'image/jpeg', 'image/png'];
    const maxFileSize = 2 * 1024 * 1024;

    function validateVehicleFile(input) {
        const errorElement = document.getElementById(
            input.id === 'registrationFile' ? 'registrationFileError' : 'insuranceFileError'
        );
        const file = input.files && input.files[0];

        input.classList.remove('is-invalid');
        input.setCustomValidity('');
        errorElement.textContent = '';

        if (!file) {
            return true;
        }

        const extension = file.name.includes('.')
            ? file.name.split('.').pop().toLowerCase()
            : '';
        const hasValidExtension = allowedExtensions.includes(extension);
        const hasValidMimeType = !file.type || allowedMimeTypes.includes(file.type);

        let message = '';
        if (!hasValidExtension || !hasValidMimeType) {
            message = 'Only PDF, JPG, JPEG and PNG files are allowed.';
        } else if (file.size > maxFileSize) {
            message = 'The file size must not exceed 2 MB.';
        }

        if (message) {
            input.classList.add('is-invalid');
            input.setCustomValidity(message);
            errorElement.textContent = message;
            input.value = '';
            return false;
        }

        return true;
    }

    document.querySelectorAll('.vehicle-document-input').forEach(function (input) {
        input.addEventListener('change', function () {
            validateVehicleFile(input);
        });
    });

    form.addEventListener('submit', function (event) {
        const filesAreValid = Array.from(
            document.querySelectorAll('.vehicle-document-input')
        ).every(validateVehicleFile);

        if (!filesAreValid) {
            event.preventDefault();
            event.stopPropagation();
        }
    });
});
</script>
@endpush
@endsection
