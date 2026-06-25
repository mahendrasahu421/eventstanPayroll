<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('exit_type', 50)->nullable()->after('resignation_date');
            $table->string('exit_reason')->nullable()->after('exit_type');
            $table->text('exit_notes')->nullable()->after('exit_reason');
            $table->foreignId('exited_by')->nullable()->after('exit_notes')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exited_by');
            $table->dropColumn(['exit_type', 'exit_reason', 'exit_notes']);
        });
    }
};
