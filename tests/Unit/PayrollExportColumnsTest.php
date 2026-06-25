<?php

namespace Tests\Unit;

use App\Exports\PayrollExport;
use PHPUnit\Framework\TestCase;

class PayrollExportColumnsTest extends TestCase
{
    public function test_allowance_columns_are_not_in_payroll_export(): void
    {
        $headings = (new PayrollExport('2026-06'))->headings();

        $this->assertNotContains('Housing', $headings);
        $this->assertNotContains('Transport', $headings);
        $this->assertNotContains('Medical', $headings);
        $this->assertNotContains('Other Allowance', $headings);
    }
}
