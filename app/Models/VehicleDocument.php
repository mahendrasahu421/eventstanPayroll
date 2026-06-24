<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VehicleDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'document_type',
        'file_path',
        'file_original_name',
        'expiry_date',
        'notes',
    ];

    protected $casts = [
        'expiry_date' => 'date',
    ];

    public const TYPE_REGISTRATION = 'registration';
    public const TYPE_INSURANCE = 'insurance';

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}