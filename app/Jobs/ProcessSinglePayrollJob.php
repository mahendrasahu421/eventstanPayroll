<?php

namespace App\Jobs;

use App\Models\Employee;
use App\Services\PayrollService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessSinglePayrollJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $employeeId,
        public readonly string $month,
        public readonly array $inputs = [],
        public readonly string $status = 'paid'
    ) {
        // You can set queue name if needed.
        // $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(PayrollService $payrollService): void
    {
        try {
            $employee = Employee::with([
                'salaryStructure',
                'company',
                'advances' => function ($query) {
                    $query->where('status', 'active')
                        ->where('pending_amount', '>', 0);
                },
                'activeAdvances',
            ])->findOrFail($this->employeeId);

            $payrollService->processEmployee($employee, $this->month, array_merge(
                $this->inputs,
                ['status' => $this->status]
            ));
        } catch (Throwable $e) {
            // Let the job fail, but log context for easier debugging.
            Log::error('ProcessSinglePayrollJob failed', [
                'employee_id' => $this->employeeId,
                'month' => $this->month,
                'status' => $this->status,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}

