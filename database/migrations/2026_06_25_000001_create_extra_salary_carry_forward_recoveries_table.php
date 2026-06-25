<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extra_salary_carry_forward_recoveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('extra_salary_carry_forward_id');
            $table->unsignedBigInteger('payroll_record_id')->nullable();
            $table->string('payroll_month');
            $table->decimal('amount', 10, 2);
            $table->timestamps();

            $table->foreign(
                'extra_salary_carry_forward_id',
                'exsal_cf_rec_carry_fk'
            )->references('id')->on('extra_salary_carry_forwards')->cascadeOnDelete();

            $table->foreign(
                'payroll_record_id',
                'exsal_cf_rec_payroll_fk'
            )->references('id')->on('payroll_records')->nullOnDelete();

            $table->unique(
                ['extra_salary_carry_forward_id', 'payroll_month'],
                'exsal_cf_recovery_month_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extra_salary_carry_forward_recoveries');
    }
};
