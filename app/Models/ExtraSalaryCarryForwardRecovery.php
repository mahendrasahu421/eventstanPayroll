<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExtraSalaryCarryForwardRecovery extends Model
{
    protected $fillable = [
        'extra_salary_carry_forward_id',
        'payroll_record_id',
        'payroll_month',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function carryForward()
    {
        return $this->belongsTo(ExtraSalaryCarryForward::class, 'extra_salary_carry_forward_id');
    }

    public function payrollRecord()
    {
        return $this->belongsTo(PayrollRecord::class);
    }
}
