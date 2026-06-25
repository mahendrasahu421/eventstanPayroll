<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            if (!Schema::hasColumn('payroll_records', 'extra_salary_last_month')) {
                $table->decimal('extra_salary_last_month', 10, 2)
                    ->default(0)
                    ->after('wps_second_transfer');
            }

            if (!Schema::hasColumn('payroll_records', 'extra_salary_paid')) {
                $table->decimal('extra_salary_paid', 10, 2)
                    ->default(0)
                    ->after('extra_salary_last_month');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            if (Schema::hasColumn('payroll_records', 'extra_salary_last_month')) {
                $table->dropColumn('extra_salary_last_month');
            }

            if (Schema::hasColumn('payroll_records', 'extra_salary_paid')) {
                $table->dropColumn('extra_salary_paid');
            }
        });
    }
};

