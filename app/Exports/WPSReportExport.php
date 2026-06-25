<?php

namespace App\Exports;

use App\Models\PayrollRecord;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WPSReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        private ?string $month = null,
        private ?int $companyId = null,
    ) {
    }

    public function collection()
    {
        return PayrollRecord::query()
            ->with(['employee.company'])
            ->whereIn('status', ['paid', 'processed', 'approved'])
            ->when($this->month, fn ($query) => $query->where('payroll_month', $this->month))
            ->when($this->companyId, function ($query) {
                $query->whereHas('employee', fn ($employeeQuery) => $employeeQuery
                    ->where('company_id', $this->companyId));
            })
            ->whereHas('employee')
            ->orderByDesc('payroll_month')
            ->get()
            ->sortBy(fn (PayrollRecord $record) => strtolower((string) $record->employee?->full_name))
            ->values();
    }

    public function headings(): array
    {
        return [
            'Payroll Month',
            'Employee Name',
            'WPS Number',
            'WPS First Salary',
            'Company',
        ];
    }

    public function map($record): array
    {
        return [
            $record->payroll_month,
            $record->employee?->full_name ?? '',
            $record->employee?->wps_personal_number
                ?: ($record->employee?->employee_code ?? ''),
            (float) ($record->wps_first_transfer ?? 0),
            $record->employee?->company?->company_name ?? '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF2B5797'],
                ],
            ],
            'D' => [
                'numberFormat' => ['formatCode' => '#,##0.00'],
            ],
        ];
    }
}
