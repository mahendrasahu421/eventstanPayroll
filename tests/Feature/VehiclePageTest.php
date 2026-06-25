<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VehicleDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehiclePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_vehicle_index(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('Vehicle Master');
    }

    public function test_vehicle_document_rejects_unsupported_format(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('vehicles.store'), [
            'plate_number' => 'TEST-001',
            'vehicle_name' => 'Test Vehicle',
            'registration_file' => UploadedFile::fake()->create(
                'registration.docx',
                100,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ),
        ]);

        $response->assertSessionHasErrors('registration_file');
        $this->assertDatabaseMissing('vehicles', ['plate_number' => 'TEST-001']);
    }

    public function test_vehicle_document_rejects_file_larger_than_two_mb(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('vehicles.store'), [
            'plate_number' => 'TEST-002',
            'vehicle_name' => 'Large File Vehicle',
            'insurance_file' => UploadedFile::fake()->create(
                'insurance.pdf',
                2049,
                'application/pdf'
            ),
        ]);

        $response->assertSessionHasErrors('insurance_file');
        $this->assertDatabaseMissing('vehicles', ['plate_number' => 'TEST-002']);
    }

    public function test_vehicle_document_is_saved_on_public_disk(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('vehicles.store'), [
            'plate_number' => 'TEST-003',
            'vehicle_name' => 'Upload Test Vehicle',
            'registration_file' => UploadedFile::fake()->create(
                'registration.pdf',
                100,
                'application/pdf'
            ),
        ]);

        $response->assertRedirect(route('vehicles.index'));

        $document = VehicleDocument::firstOrFail();
        $this->assertStringStartsWith('vehicle-documents/', $document->file_path);
        Storage::disk('public')->assertExists($document->file_path);
    }
}
