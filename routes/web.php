<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\AdvanceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\Auth\LoginController;

// ── Authentication ────────────────────────────────────────────────────────────

Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

// ── Authenticated Routes ──────────────────────────────────────────────────────
// Company Master Routes
Route::prefix('master')->middleware(['auth'])->group(function () {
    // Department routes
    Route::get('/departments', [DepartmentController::class, 'index'])->middleware('can:departments.view')->name('departments.index');
    Route::get('/departments/data', [DepartmentController::class, 'getData'])->middleware('can:departments.view')->name('departments.data');
    Route::get('/departments/create', [DepartmentController::class, 'create'])->middleware('can:departments.manage')->name('departments.create');
    Route::post('/departments', [DepartmentController::class, 'store'])->middleware('can:departments.manage')->name('departments.store');
    Route::get('/departments/{id}/edit', [DepartmentController::class, 'edit'])->middleware('can:departments.manage')->name('departments.edit');
    Route::put('/departments/{id}', [DepartmentController::class, 'update'])->middleware('can:departments.manage')->name('departments.update');
    Route::delete('/departments/{id}', [DepartmentController::class, 'destroy'])->middleware('can:departments.manage')->name('departments.destroy');

    // Designation routes
    Route::get('/designations', [DesignationController::class, 'index'])->middleware('can:designations.view')->name('designations.index');
    Route::get('/designations/data', [DesignationController::class, 'getData'])->middleware('can:designations.view')->name('designations.data');
    Route::get('/designations/create', [DesignationController::class, 'create'])->middleware('can:designations.manage')->name('designations.create');
    Route::post('/designations', [DesignationController::class, 'store'])->middleware('can:designations.manage')->name('designations.store');
    Route::get('/designations/{id}/edit', [DesignationController::class, 'edit'])->middleware('can:designations.manage')->name('designations.edit');
    Route::put('/designations/{id}', [DesignationController::class, 'update'])->middleware('can:designations.manage')->name('designations.update');
    Route::delete('/designations/{id}', [DesignationController::class, 'destroy'])->middleware('can:designations.manage')->name('designations.destroy');
    Route::patch('/designations/{id}/status', [DesignationController::class, 'updateStatus'])->middleware('can:designations.manage')->name('designations.status');
});


Route::prefix('company')->middleware(['auth'])->group(function () {
    Route::get('/profile', [CompanyController::class, 'index'])->middleware('can:company.view')->name('company.profile');
    Route::put('/profile', [CompanyController::class, 'updateProfile'])->middleware('can:company.update')->name('company.profile.update');
    Route::get('companies-data', [CompanyController::class, 'getData'])->middleware('can:company.view')->name('companies.data');
    // Departmentss
    Route::get('/departments', [DepartmentController::class, 'index'])->middleware('can:departments.view')->name('company.departments');
    Route::post('/departments', [DepartmentController::class, 'store'])->middleware('can:departments.manage')->name('company.departments.store');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->middleware('can:departments.manage')->name('company.departments.update');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->middleware('can:departments.manage')->name('company.departments.destroy');

    // Designations
    Route::get('/designations', [DesignationController::class, 'index'])->middleware('can:designations.view')->name('company.designations');
    Route::post('/designations', [DesignationController::class, 'store'])->middleware('can:designations.manage')->name('company.designations.store');
    Route::put('/designations/{designation}', [DesignationController::class, 'update'])->middleware('can:designations.manage')->name('company.designations.update');
    Route::delete('/designations/{designation}', [DesignationController::class, 'destroy'])->middleware('can:designations.manage')->name('company.designations.destroy');

});


Route::middleware(['auth'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'index'])->middleware('can:settings.manage')->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])->middleware('can:settings.manage')->name('settings.update');
    Route::get('/activity-logs', [SettingsController::class, 'activityLogs'])->middleware('can:activity_logs.view')->name('activity-logs');

    // Employee documents for all employees (admin/super_admin)
    Route::get('/employee-documents', [SettingsController::class, 'employeeDocuments'])
        ->middleware('can:documents.view')->name('employee-documents');
    Route::get('/employee-documents/{document}/view', [SettingsController::class, 'viewEmployeeDocument'])
        ->middleware(['can:documents.view', 'signed'])->name('employee-documents.view');
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');

    // AI (Gemini) - Dashboard summary + latest slip explanation
    Route::post('/ai/dashboard/summary', [\App\Http\Controllers\AI\DashboardAIController::class, 'aiSummary'])
        ->middleware('can:dashboard.view')->name('ai.dashboard.summary');
    Route::post('/ai/dashboard/latest-slip', [\App\Http\Controllers\AI\DashboardAIController::class, 'explainLatestSlip'])
        ->middleware('can:dashboard.view')->name('ai.dashboard.latest-slip');
    Route::resource('users', UserController::class)->middleware('can:users.manage');
    Route::resource('companies', CompanyController::class)->middleware('can:company.update');

// ── Permission Master (Admin) ──────────────────────────────────────────────
Route::middleware(['auth'])->group(function () {
    Route::prefix('permissions')->name('permissions.')->middleware('can:permissions.manage')->group(function () {
        Route::get('/roles', [\App\Http\Controllers\PermissionController::class, 'rolesIndex'])->name('roles.index');
        Route::get('/roles/create', [\App\Http\Controllers\PermissionController::class, 'rolesCreate'])->name('roles.create');
        Route::post('/roles', [\App\Http\Controllers\PermissionController::class, 'rolesStore'])->name('roles.store');
        Route::get('/roles/{role}/permissions', [\App\Http\Controllers\PermissionController::class, 'rolePermissionsEdit'])->name('roles.permissions.edit');
        Route::put('/roles/{role}/permissions', [\App\Http\Controllers\PermissionController::class, 'rolePermissionsUpdate'])->name('roles.permissions.update');

        Route::get('/permissions', [\App\Http\Controllers\PermissionController::class, 'permissionsIndex'])->name('permissions.index');
        Route::get('/permissions/create', [\App\Http\Controllers\PermissionController::class, 'permissionsCreate'])->name('permissions.create');
        Route::post('/permissions', [\App\Http\Controllers\PermissionController::class, 'permissionsStore'])->name('permissions.store');

        Route::get('/users/{user}/roles', [\App\Http\Controllers\PermissionController::class, 'userRolesEdit'])->name('users.roles.edit');
        Route::put('/users/{user}/roles', [\App\Http\Controllers\PermissionController::class, 'userRolesUpdate'])->name('users.roles.update');
    });
});

// Company documents (AJAX)
Route::get('/companies/{company}/documents', [CompanyController::class, 'documents'])
    ->middleware('can:company.view')->name('companies.documents');
Route::get('/company-documents/{document}/file', [CompanyController::class, 'documentFile'])
    ->middleware(['can:company.view', 'signed'])->name('companies.documents.file');
Route::resource('vehicles', VehicleController::class);
Route::post('/vehicles/{vehicle}/documents', [VehicleController::class, 'uploadDocument'])
    ->middleware('can:vehicles.update')->name('vehicles.documents.upload');




    // ── Employees ─────────────────────────────────────────────────────────────
    Route::prefix('employees')->name('employees.')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])->middleware('can:employees.view')->name('index');
        Route::get('/create', [EmployeeController::class, 'create'])->middleware('can:employees.create')->name('create');
        Route::post('/', [EmployeeController::class, 'store'])->middleware('can:employees.create')->name('store');
        Route::get('/employees/ajax', [EmployeeController::class, 'ajaxEmployees'])->middleware('can:employees.view')->name('ajax');

        // Dependent dropdown (Designations by Department)
        Route::get('/designations/{department}', [EmployeeController::class, 'designationsByDepartment'])
              ->middleware('can:employees.view')->name('designations.byDepartment');

        // Import
        Route::get('/import/form', [EmployeeController::class, 'showImport'])->middleware('can:employees.import')->name('import.form');
        Route::get('/import/template', [EmployeeController::class, 'downloadImportTemplate'])->middleware('can:employees.import')->name('import.template');
        Route::post('/import/store', [EmployeeController::class, 'import'])->middleware('can:employees.import')->name('import.store');
        Route::get('/reports/exited', [EmployeeController::class, 'exitedEmployees'])->middleware('can:employees.view')->name('exited.report');
        Route::get('/reports/exited/export', [EmployeeController::class, 'exportExitedEmployees'])->middleware('can:employees.view')->name('exited.export');

        Route::get('/{employee}', [EmployeeController::class, 'show'])->middleware('can:employees.view')->name('show');
        Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])->middleware('can:employees.update')->name('edit');
        Route::put('/{employee}', [EmployeeController::class, 'update'])->middleware('can:employees.update')->name('update');
        Route::patch('/{employee}/exit', [EmployeeController::class, 'exitEmployee'])->middleware('can:employees.exit')->name('exit');

        // Salary setup
        Route::get('/{employee}/salary', [EmployeeController::class, 'salarySetup'])->middleware('can:employees.update')->name('salary');
        Route::post('/{employee}/salary', [EmployeeController::class, 'saveSalarySetup'])->middleware('can:employees.update')->name('salary.save');

        // Documents
        Route::post('/{employee}/documents', [EmployeeController::class, 'uploadDocument'])->middleware('can:employees.documents')->name('documents.upload');
    });

    // ── Payroll ───────────────────────────────────────────────────────────────
    Route::prefix('payroll')->name('payroll.')->group(function () {

        Route::get('/employees/by-company', [PayrollController::class, 'getEmployeesByCompany'])->middleware('can:payroll.process')->name('employees.by.company');
        Route::get('/employee-defaults/{id}', [PayrollController::class, 'employeeDefaults'])->middleware('can:payroll.process')->name('employee-defaults');
        Route::get('/process', [PayrollController::class, 'processForm'])->middleware('can:payroll.process')->name('process');
        Route::post('/calculate', [PayrollController::class, 'calculate'])->middleware('can:payroll.process')->name('calculate');
        Route::post('/preview-breakdown', [PayrollController::class, 'previewBreakdown'])->middleware('can:payroll.process')->name('preview.breakdown');
        Route::get('/bulk', [PayrollController::class, 'bulkForm'])->middleware('can:payroll.bulk')->name('bulk');
        Route::post('/bulk', [PayrollController::class, 'bulkProcess'])->middleware('can:payroll.bulk')->name('bulk.process');
        Route::post('/bulk/preview', [PayrollController::class, 'bulkPreview'])->middleware('can:payroll.bulk')->name('bulk.preview');
        Route::post('/bulk/preview/export', [PayrollController::class, 'exportBulkPreview'])->middleware('can:payroll.bulk')->name('bulk.preview.export');

        Route::get('/custom-payment', [PayrollController::class, 'customPaymentForm'])->middleware('can:payroll.custom')->name('custom-payment');
        Route::post('/custom-payment', [PayrollController::class, 'customPayment'])->middleware('can:payroll.custom')->name('custom-payment.store');
        Route::get('/history', [PayrollController::class, 'history'])->middleware('can:payroll.view')->name('history');
        Route::get('/history/data', [PayrollController::class, 'historyData'])->middleware('can:payroll.view')->name('history.data');
        Route::get('/outstanding', [PayrollController::class, 'outstandingRegister'])
            ->middleware('can:outstanding.view')->name('outstanding.index');
        Route::get('/outstanding/data', [PayrollController::class, 'outstandingData'])
            ->middleware('can:outstanding.view')->name('outstanding.data');
        Route::patch('/outstanding/{carryForward}', [PayrollController::class, 'updateOutstanding'])
            ->middleware('can:outstanding.update')->name('outstanding.update');
        Route::delete('/history/month-records', [PayrollController::class, 'destroyMonth'])
            ->middleware('can:payroll.delete')->name('history.destroy-month');
        Route::post('/{record}/status', [PayrollController::class, 'updateStatus'])->middleware('can:payroll.update')->name('status');
        Route::delete('/{record}', [PayrollController::class, 'destroy'])->middleware('can:payroll.delete')->name('destroy');
        Route::get('/{record}/slip', [PayrollController::class, 'salarySlip'])->middleware('can:payroll.view')->name('slip');

        // AI (Gemini) - Salary slip explanation
        Route::post('/ai/explain-slip', [\App\Http\Controllers\AI\PayrollAIController::class, 'explainSalarySlip'])
            ->middleware('can:payroll.view')->name('ai.explain-slip');

        Route::get('/reports', [PayrollController::class, 'reports'])->middleware('can:reports.view')->name('reports');
        Route::get('/export/excel', [PayrollController::class, 'exportExcel'])->middleware('can:reports.export')->name('export.excel');
        Route::get('/wps', [PayrollController::class, 'wpsReport'])->middleware('can:wps.view')->name('wps');
        Route::get('/wps/data', [PayrollController::class, 'wpsData'])->middleware('can:wps.view')->name('wps.data');
        Route::patch('/wps/{record}/salary', [PayrollController::class, 'updateWpsSalary'])
            ->middleware('can:wps.update')->name('wps.salary.update');
        Route::get('/wps/export', [PayrollController::class, 'exportWPS'])->middleware('can:wps.export')->name('wps.export');
        Route::get('/download-template', [PayrollController::class, 'downloadTemplate'])->middleware('can:payroll.bulk')->name('download-template');
    });

    // ── Advances ──────────────────────────────────────────────────────────────
    Route::get('/advances/data', [AdvanceController::class, 'getData'])->middleware('can:advances.view')->name('advances.data');
    Route::get('/advances', [AdvanceController::class, 'index'])->middleware('can:advances.view')->name('advances.index');
    Route::get('/advances/create', [AdvanceController::class, 'create'])->middleware('can:advances.create')->name('advances.create');
    Route::post('/advances', [AdvanceController::class, 'store'])->middleware('can:advances.create')->name('advances.store');
    Route::get('/advances/{advance}', [AdvanceController::class, 'show'])->middleware('can:advances.view')->name('advances.show');
    Route::delete('/advances/{advance}', [AdvanceController::class, 'destroy'])->middleware('can:advances.delete')->name('advances.destroy');
    Route::get('/advances/{advance}/receipt', [AdvanceController::class, 'receipt'])
        ->middleware(['can:advances.view', 'signed'])->name('advances.receipt');

});

