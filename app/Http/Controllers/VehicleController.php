<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class VehicleController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Vehicle::class);

        $vehicles = Vehicle::query()
            ->withCount('documents')->orderBy('created_at', 'desc')
            ->paginate(20);

        $expiringVehicles = Vehicle::query()
            ->where('is_active', true)
            ->where(function ($query) {
                foreach (['registration_expiry_date', 'insurance_expiry_date', 'permit_expiry_date'] as $field) {
                    $query->orWhereBetween($field, [now()->toDateString(), now()->addMonth()->toDateString()]);
                }
            })
            ->orderBy('registration_expiry_date')
            ->get();

        return view('vehicles.index', compact('vehicles', 'expiringVehicles'));
    }

    public function create()
    {
        $this->authorize('create', Vehicle::class);

        return view('vehicles.create', [
            'vehicle' => new Vehicle(),
            'documents' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Vehicle::class);

        $vehicle = DB::transaction(function () use ($request) {
            $vehicle = Vehicle::create($this->validatedData($request));

            if ($request->hasFile('registration_file')) {
                $this->saveDocument($request, $vehicle, VehicleDocument::TYPE_REGISTRATION);
            }
            if ($request->hasFile('insurance_file')) {
                $this->saveDocument($request, $vehicle, VehicleDocument::TYPE_INSURANCE);
            }

            return $vehicle;
        });

        return redirect()->route('vehicles.index')->with('success', 'Vehicle created successfully.');
    }

    public function edit(Vehicle $vehicle)
    {
        $this->authorize('update', $vehicle);

        $documents = VehicleDocument::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereIn('document_type', ['registration', 'insurance'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('vehicles.create', compact('vehicle', 'documents'));
    }

    public function show(Vehicle $vehicle)
    {
        $this->authorize('view', $vehicle);

        return redirect()->route('vehicles.edit', $vehicle);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $this->authorize('update', $vehicle);

        DB::transaction(function () use ($request, $vehicle) {
            $vehicle->update($this->validatedData($request, $vehicle));

            if ($request->hasFile('registration_file')) {
                $this->saveDocument($request, $vehicle, VehicleDocument::TYPE_REGISTRATION);
            }
            if ($request->hasFile('insurance_file')) {
                $this->saveDocument($request, $vehicle, VehicleDocument::TYPE_INSURANCE);
            }
        });
        
        return redirect()->route('vehicles.index')->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle)
    {
        $this->authorize('delete', $vehicle);

        // TODO: Delete associated documents from storage
        // Storage::deleteDirectory('public/vehicle-documents/' . $vehicle->id);
        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('success', 'Vehicle deleted successfully.');
    }

    public function uploadDocument(Request $request, Vehicle $vehicle)
    {
        $this->authorize('update', $vehicle);

        $documentType = $request->input('document_type');
        $fileInputName = $documentType . '_file';
        $expiryInputName = $documentType . '_expiry_date';
        $notesInputName = $documentType . '_notes';

        $request->validate([
            'document_type' => 'required|in:' . VehicleDocument::TYPE_REGISTRATION . ',' . VehicleDocument::TYPE_INSURANCE,
            $fileInputName => 'required|file|max:2048|mimes:pdf,jpg,jpeg,png',
            $expiryInputName => 'nullable|date',
            $notesInputName => 'nullable|string|max:500',
        ], [
            $fileInputName.'.required' => 'The '.$documentType.' document is required.',
            $fileInputName.'.mimes' => 'Only PDF, JPG, JPEG and PNG files are allowed.',
            $fileInputName.'.max' => 'The file size must not exceed 2 MB.',
        ]);

        if ($request->hasFile($fileInputName)) {
            $this->saveDocument($request, $vehicle, $documentType);
        }

        return redirect()->back()->with('success', 'Document uploaded successfully.');
    }

    private function validatedData(Request $request, ?Vehicle $vehicle = null): array
    {
        $vehicleId = $vehicle?->id;

        $data = $request->validate([
            'vehicle_code' => "nullable|string|max:50|unique:vehicles,vehicle_code,{$vehicleId}",
            'plate_number' => "required|string|max:50|unique:vehicles,plate_number,{$vehicleId}",
            'vehicle_name' => 'required|string|max:150',
            'vehicle_type' => 'nullable|string|max:100',
            'registration_expiry_date' => 'nullable|date',
            'insurance_expiry_date' => 'nullable|date',
            'permit_expiry_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'registration_file' => 'nullable|file|max:2048|mimes:pdf,jpg,jpeg,png',
            'insurance_file' => 'nullable|file|max:2048|mimes:pdf,jpg,jpeg,png',
        ], [
            'registration_file.mimes' => 'Only PDF, JPG, JPEG and PNG files are allowed.',
            'registration_file.max' => 'The registration file size must not exceed 2 MB.',
            'insurance_file.mimes' => 'Only PDF, JPG, JPEG and PNG files are allowed.',
            'insurance_file.max' => 'The insurance file size must not exceed 2 MB.',
        ]);

        $data['is_active'] = $request->has('is_active');

        return $data;
    }

    private function saveDocument(Request $request, Vehicle $vehicle, string $documentType): void
    {
        $fileInputName = $documentType . '_file';
        $expiryInputName = 'registration_expiry_date'; // Use main expiry date field
        if ($documentType === 'insurance') {
            $expiryInputName = 'insurance_expiry_date';
        }
        $notesInputName = 'notes'; // Use the main notes field from the form

        $file = $request->file($fileInputName);
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        $safeName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeName = Str::slug($safeName) ?: $documentType;
        $storedName = $safeName . '-' . $vehicle->id . '-' . Str::uuid() . '.' . $extension;

        $storedPath = $file->storeAs(
            'vehicle-documents/' . $vehicle->id,
            $storedName,
            'public'
        );

        if (!$storedPath || !Storage::disk('public')->exists($storedPath)) {
            throw new RuntimeException('Vehicle document could not be stored. Please try again.');
        }

        try {
            VehicleDocument::create([
                'vehicle_id' => $vehicle->id,
                'document_type' => $documentType,
                'file_path' => $storedPath,
                'file_original_name' => $originalName,
                'expiry_date' => $request->input($expiryInputName) ?? null,
                'notes' => $request->input($notesInputName) ?? null,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPath);
            throw $exception;
        }
    }
}
