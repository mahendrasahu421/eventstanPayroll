<?php

namespace App\Http\Controllers;

use App\Models\AdvancePayment;
use App\Models\Employee;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;

class AdvanceController extends Controller
{
    public function index(Request $request)
    {
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        
        $advances = AdvancePayment::with('employee')
            ->where(function ($query) {
                $query->where('reason', 'NOT LIKE', '%Visa Charges%')
                    ->orWhereNull('reason');
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('employee'), fn ($query) => $query->where('employee_id', $request->employee))
            ->orderBy('created_at', 'desc')
            ->get();

        return view('advances.index', compact('employees', 'advances'));
    }

    /**
     * Fetch data for AJAX DataTables
     */
    public function getData(Request $request)
    {
        $query = AdvancePayment::with(['employee'])
            // Exclude Visa Charges as requested: "visa deduction ko advance mai na kro"
            ->where('reason', 'NOT LIKE', '%Visa Charges%')->orWhereNull('reason')
            ->orderBy('created_at', 'desc')
            // Ensure receipt_path is available in the JSON response
            ->select(['id','employee_id','amount','advance_date','reason','installment_amount','total_installments','paid_installments','recovered_amount','pending_amount','status','created_by','receipt_path','created_at']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        return DataTables::of($query)
            ->addColumn('employee_info', function ($advance) {
                $emp = $advance->employee;
                if (!$emp) return '<span class="text-muted">N/A</span>';
                return '
                    <div class="fw-bold">' . e($emp->full_name) . '</div>
                    <small class="text-muted">' . e($emp->employee_code) . '</small>
                ';
            })
            ->addColumn('amount_formatted', function ($advance) {
                return '
                    <div class="fw-bold text-primary">AED ' . number_format($advance->amount, 2) . '</div>
                    <small class="text-muted">' . $advance->total_installments . ' Installments</small>
                ';
            })
            ->addColumn('progress', function ($advance) {
                $percent = ($advance->amount > 0) ? round(($advance->recovered_amount / $advance->amount) * 100) : 0;
                $color = $percent >= 100 ? 'success' : ($percent > 0 ? 'primary' : 'secondary');
                return '
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold">' . $percent . '%</small>
                        <small class="text-muted">AED ' . number_format($advance->pending_amount, 2) . ' Left</small>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-' . $color . '" role="progressbar" style="width: ' . $percent . '%"></div>
                    </div>
                ';
            })
            ->addColumn('status_badge', function ($advance) {
                $class = match($advance->status) {
                    'active' => 'bg-success',
                    'fully_recovered' => 'bg-info',
                    'cancelled' => 'bg-danger',
                    default => 'bg-secondary'
                };
                return '<span class="badge ' . $class . '">' . ucfirst(str_replace('_', ' ', $advance->status)) . '</span>';
            })
            ->addColumn('actions', function ($advance) {
                $viewBtn = '<a href="' . route('advances.show', $advance->id) . '" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>';
                $receiptUrl = URL::temporarySignedRoute(
                    'advances.receipt',
                    now()->addMinutes(30),
                    $advance
                );
                $receiptBtn = $advance->receipt_path ? ' <a href="' . $receiptUrl . '" target="_blank" class="btn btn-sm btn-outline-info" title="Receipt"><i class="bi bi-file-earmark-pdf"></i></a>' : '';
                return '<div class="btn-group">' . $viewBtn . $receiptBtn . '</div>';
            })
            ->rawColumns(['employee_info', 'amount_formatted', 'progress', 'status_badge', 'actions'])
            ->make(true);
    }

    public function create()
    {
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        return view('advances.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id'         => 'required|exists:employees,id',
            'amount'              => 'required|numeric|min:1',
            'advance_date'        => 'required|date',
            'reason'              => 'nullable|string',
            'installment_amount'  => 'required|numeric|min:1',
            'total_installments'  => 'required|integer|min:1',
        ]);


        $validated['pending_amount'] = $validated['amount'];
        $validated['created_by']     = auth()->id();

        $advance = AdvancePayment::create($validated);
        $advance->load(['employee.department', 'createdBy']);

        // Generate receipt PDF immediately (so receipt_path gets populated)
        // resources/views/advances/receipt.blade.php is used as the PDF template.
        $receiptRelativePath = null;

        try {
            $receiptRelativePath = 'advance_receipts/advance_receipt_' . $advance->id . '.pdf';

            $pdf = Pdf::loadView('advances.receipt', [
                'advance' => $advance,
            ]);

            // Ensure target directory exists before saving PDF.
            $publicDisk = Storage::disk('public');
            $targetDir = $publicDisk->path('advance_receipts');
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }

            // Store under storage/app/public/... and save relative path into DB.
            $absoluteStoragePath = $publicDisk->path($receiptRelativePath);
            $pdf->save($absoluteStoragePath);


            $advance->update([
                'receipt_path' => $receiptRelativePath,
            ]);

            $advance->refresh();
        } catch (\Throwable $e) {
            // Keep advance creation successful even if receipt PDF generation fails.
            // You can check storage/logs for the real cause.
            ActivityLog::record('advance_receipt_generate_failed',
                "Failed to generate receipt for advance #{$advance->id}. Error: {$e->getMessage()}",
                $advance
            );
        }

        ActivityLog::record('advance_created', "Advance of {$advance->amount} created for employee #{$advance->employee_id}", $advance);

        return redirect()->route('advances.show', $advance)->with(
            'success',
            $receiptRelativePath ? 'Advance saved. Receipt generated.' : 'Advance payment recorded (receipt generation failed).'
        );





    }

    public function show(AdvancePayment $advance)
    {
        $advance->load(['employee', 'recoveries.payrollRecord']);
        return view('advances.show', compact('advance'));
    }

    public function receipt(AdvancePayment $advance)
    {
        abort_unless($advance->receipt_path && Storage::disk('public')->exists($advance->receipt_path), 404);

        return Response::file(Storage::disk('public')->path($advance->receipt_path));
    }

    public function destroy(AdvancePayment $advance)
    {
        $advance->update(['status' => 'cancelled']);
        ActivityLog::record('advance_cancelled', "Advance #{$advance->id} cancelled", $advance);
        return redirect()->route('advances.index')->with('success', 'Advance cancelled.');
    }
}
