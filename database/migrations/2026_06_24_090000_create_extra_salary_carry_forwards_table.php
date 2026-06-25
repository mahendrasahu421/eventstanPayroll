<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extra_salary_carry_forwards', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')->constrained()->onDelete('cascade');

            // The payroll month where the negative balance was generated.
            $table->string('source_payroll_month'); // YYYY-MM

            // The payroll month where recovery/adjustment is applied.
            $table->string('recovery_payroll_month')->nullable(); // YYYY-MM

            // The amount that became "advance" due to negative balance.
            $table->decimal('carry_amount', 10, 2)->default(0);

            // Amount actually recovered/adjusted in recovery_payroll_month.
            $table->decimal('recovered_amount', 10, 2)->default(0);

            // draft/applied
            $table->string('status')->default('active');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Keep indexes short to avoid MySQL identifier-length issues
            $table->index(['employee_id', 'source_payroll_month'], 'exsal_cf_emp_src_idx');
            $table->index(['employee_id', 'recovery_payroll_month'], 'exsal_cf_emp_rec_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extra_salary_carry_forwards');
    }
};

