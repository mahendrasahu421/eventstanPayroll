<?php

namespace App\Exports;

use App\Models\Employee;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PayrollExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        private string $month,
        private ?string $status = null,
        private ?int $companyId = null,
        private ?string $search = null,
    ) {
    }

    public function collection()
    {
        $query = Employee::query()
            ->where('employees.status', 'active')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->leftJoin('payroll_records', function ($join) {
                $join->on('employees.id', '=', 'payroll_records.employee_id')
                    ->where('payroll_records.payroll_month', '=', $this->month)
                    ->whereNull('payroll_records.deleted_at');
            })
            ->select([
                'employees.employee_code',
                'employees.first_name',
                'employees.last_name',
                'departments.name as department_name',
                'payroll_records.working_days',
                'payroll_records.present_days',
                'payroll_records.leave_days',
                'payroll_records.overtime_hours',
                'payroll_records.basic_salary',
                'payroll_records.overtime_amount',
                'payroll_records.gross_salary',
                'payroll_records.food_deduction',
                'payroll_records.visa_deduction',
                'payroll_records.insurance_deduction',
                'payroll_records.advance_deduction',
                'payroll_records.other_deduction',
                'payroll_records.extra_salary_last_month',
                'payroll_records.total_deductions',
                'payroll_records.net_salary',
                'payroll_records.wps_first_transfer',
                'payroll_records.wps_second_transfer',
                'payroll_records.status as payroll_status',
            ]);

        if ($this->companyId) {
            $query->where('employees.company_id', $this->companyId);
        }

        if ($this->status === 'pending') {
            $query->whereNull('payroll_records.id');
        } elseif ($this->status) {
            $query->where('payroll_records.status', $this->status);
        } else {
            $query->whereNotNull('payroll_records.id');
        }

        if ($this->search !== null && $this->search !== '') {
            $search = $this->search;
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('employees.employee_code', 'like', "%{$search}%")
                    ->orWhere('employees.first_name', 'like', "%{$search}%")
                    ->orWhere('employees.last_name', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderBy('employees.first_name')
            ->orderBy('employees.last_name')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Employee Code',
            'Employee Name',
            'Department',
            'Payroll Month',
            'Working Days',
            'Present Days',
            'Leave Days',
            'OT Hours',
            'Basic Salary',
            'Overtime Amount',
            'Gross Salary',
            'Food Ded.',
            'Visa Ded.',
            'Insurance Ded.',
            'Advance Ded.',
            'Outstanding Recovery',
            'Other Ded.',
            'Total Deductions',
            'Net Salary',
            'WPS 1st Transfer',
            'WPS 2nd Transfer',
            'Status',
        ];
    }

    public function map($row): array
    {
        return [
            $row->employee_code,
            trim($row->first_name . ' ' . $row->last_name),
            $row->department_name ?? 'N/A',
            $this->month,
            $row->working_days ?? 0,
            $row->present_days ?? 0,
            $row->leave_days ?? 0,
            $row->overtime_hours ?? 0,
            $row->basic_salary ?? 0,
            $row->overtime_amount ?? 0,
            $row->gross_salary ?? 0,
            $row->food_deduction ?? 0,
            $row->visa_deduction ?? 0,
            $row->insurance_deduction ?? 0,
            $row->advance_deduction ?? 0,
            $row->extra_salary_last_month ?? 0,
            $row->other_deduction ?? 0,
            $row->total_deductions ?? 0,
            $row->net_salary ?? 0,
            $row->wps_first_transfer ?? 0,
            $row->wps_second_transfer ?? 0,
            $row->payroll_status ? ucfirst($row->payroll_status) : 'On Vacation',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF2B5797'],
                ],
            ],
        ];
    }
}
