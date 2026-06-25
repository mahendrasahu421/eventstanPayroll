<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExtraSalaryCarryForward extends Model
{
    protected $fillable = [
        'employee_id',
        'source_payroll_month',
        'recovery_payroll_month',
        'carry_amount',
        'recovered_amount',
        'status',
        'created_by',
    ];

    protected $casts = [
        'carry_amount' => 'decimal:2',
        'recovered_amount' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function recoveries()
    {
        return $this->hasMany(ExtraSalaryCarryForwardRecovery::class);
    }
}
