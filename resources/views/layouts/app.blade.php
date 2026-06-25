<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PayRoll Manager') — {{ config('app.name') }}</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --sidebar-width: 260px;
            --primary: #2B5797;
            --primary-dark: #1e3f6e;
            --primary-light: #3a7bd5;
            --success: #10B981;
            --danger: #EF4444;
            --warning: #F59E0B;
            --spacing-xs: 0.5rem;
            --spacing-sm: 1rem;
            --spacing-md: 1.5rem;
            --spacing-lg: 2rem;
            --border-radius: 12px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
            --glass-bg: rgba(255, 255, 255, 0.85);
            --glass-border: 1px solid rgba(255, 255, 255, 0.2);
            --font-title: 700 1.4rem / 1.3 'Segoe UI', sans-serif;
            --font-body: 400 .875rem / 1.45 'Segoe UI', sans-serif;
        }

        body {
            background: #f4f6fb;
            font-family: 'Segoe UI', sans-serif;
            font-size: .875rem;
        }

        /* Sidebar */
        #sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: var(--primary);
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            transition: transform .3s ease;

            /* ← add these two lines */
            height: 100vh;
            overflow-y: auto;
        }

        #sidebar .brand {
            padding: 1.2rem 1.5rem;
            background: var(--primary-dark);
            color: #fff;
            font-size: 1.1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: .6rem;
        }

        #sidebar .nav-link {
            color: rgba(255, 255, 255, .8);
            padding: .55rem 1.5rem;
            display: flex;
            align-items: center;
            gap: .7rem;
            font-size: .9rem;
            border-radius: 0;
            transition: background .2s;
        }

        #sidebar .nav-link:hover,
        #sidebar .nav-link.active {
            background: rgba(255, 255, 255, .15);
            color: #fff;
        }

        #sidebar .nav-section {
            padding: .8rem 1.5rem .3rem;
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: rgba(255, 255, 255, .5);
        }

        #sidebar .sidebar-group-toggle {
            width: 100%;
            border: 0;
            background: transparent;
            color: rgba(255, 255, 255, .82);
            padding: .72rem 1.25rem;
            display: flex;
            align-items: center;
            gap: .7rem;
            font-size: .9rem;
            font-weight: 600;
            text-align: left;
        }

        #sidebar .sidebar-group-toggle:hover,
        #sidebar .sidebar-group-toggle.active {
            background: rgba(255, 255, 255, .12);
            color: #fff;
        }

        #sidebar .sidebar-group-toggle .chevron {
            margin-left: auto;
            transition: transform .2s ease;
        }

        #sidebar .sidebar-group-toggle[aria-expanded="true"] .chevron {
            transform: rotate(180deg);
        }

        #sidebar .sidebar-submenu {
            background: rgba(0, 0, 0, .1);
        }

        #sidebar .sidebar-submenu .nav-link {
            padding-left: 2.75rem;
            font-size: .86rem;
        }

        /* Main content */
        #main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .topbar {
            background: #fff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .08);
            padding: .6rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 99;
            font-size: .84rem;
        }

        .page-content {
            padding: 1.5rem;
        }

        /* Cards */
        .stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .07);
            transition: transform .2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            backdrop-filter: blur(10px);
            background: var(--glass-bg);
            border: var(--glass-border);
            transition: all 0.2s ease;
        }

        .card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-2px);
        }

        .card-header {
            border-radius: var(--border-radius) var(--border-radius) 0 0 !important;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.9);
            font-size: .95rem;
        }

        /* Badges */
        .badge-active {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-processed {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-draft {
            background: #f3f4f6;
            color: #374151;
        }

        .badge-approved {
            background: #ede9fe;
            color: #5b21b6;
        }

        @media (max-width: 768px) {
            #sidebar {
                transform: translateX(-100%);
            }

            #sidebar.open {
                transform: translateX(0);
            }

            #main {
                margin-left: 0;
            }
        }


        /* Modern Form Styles */
        .form-floating>label {
            color: #6b7280;
            font-weight: 500;
            padding-left: 0.75rem;
        }

        .form-control,
        .form-select {
            border-radius: var(--border-radius);
            border: 1px solid #e5e7eb;
            padding: .6rem .75rem;
            font-size: .875rem;
            transition: all 0.2s ease;
            background: rgba(255, 255, 255, 0.9);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(43, 87, 151, 0.15);
            background: #fff;
            transform: translateY(-1px);
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container .select2-selection--single,
        .select2-container .select2-selection--multiple {
            min-height: 40px;
            border: 1px solid #e5e7eb;
            border-radius: var(--border-radius);
            background: rgba(255, 255, 255, 0.9);
            transition: all 0.2s ease;
        }

        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: .75rem;
            padding-right: 2.5rem;
            font-size: .875rem;
        }

        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 38px;
            right: 0.75rem;
        }

        .select2-container .select2-selection--multiple {
            padding: 0.45rem 0.75rem;
        }

        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--focus .select2-selection--multiple,
        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--multiple {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(43, 87, 151, 0.15);
            background: #fff;
        }

        .select2-dropdown {
            border: 2px solid #e5e7eb;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            z-index: 2055;
        }

        .select2-search--dropdown {
            padding: 0.65rem;
        }

        .select2-search--dropdown .select2-search__field {
            border: 2px solid #e5e7eb;
            border-radius: 0.6rem;
            padding: 0.55rem 0.75rem;
            outline: none;
        }

        .select2-search--dropdown .select2-search__field:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(43, 87, 151, 0.12);
        }

        .select2-results__option {
            padding: 0.65rem 0.85rem;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: var(--primary);
        }

        .form-select-sm + .select2-container .select2-selection--single {
            min-height: 38px;
        }

        .form-select-sm + .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 34px;
            font-size: 0.875rem;
            padding-left: 0.75rem;
        }

        .form-select-sm + .select2-container .select2-selection--single .select2-selection__arrow {
            height: 34px;
        }

        select.is-invalid + .select2-container .select2-selection {
            border-color: var(--danger);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border: none;
            border-radius: calc(var(--border-radius) / 1.5);
            font-weight: 600;
            padding: .55rem 1rem;
            transition: all 0.2s ease;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .upload-zone {
            border: 3px dashed #d1d5db;
            border-radius: var(--border-radius);
            padding: var(--spacing-lg);
            text-align: center;
            transition: all 0.2s ease;
            background: rgba(255, 255, 255, 0.7);
            cursor: pointer;
        }

        .upload-zone.dragover {
            border-color: var(--primary);
            background: rgba(43, 87, 151, 0.05);
        }

        h1,
        h2,
        h3 {
            font: var(--font-title);
            color: #1f2937;
        }

        .page-content .display-6,
        .page-content h1 {
            font-size: 1.5rem !important;
        }

        .page-content h2 {
            font-size: 1.35rem !important;
        }

        .page-content h3 {
            font-size: 1.2rem !important;
        }

        .page-content h4,
        .page-content h5 {
            font-size: 1rem;
        }

        .page-content h6,
        .form-label {
            font-size: .875rem;
        }

        .btn {
            font-size: .84rem;
            padding: .48rem .8rem;
        }

        .btn-sm {
            font-size: .78rem;
            padding: .3rem .55rem;
        }

        .table {
            font-size: .84rem;
        }

        .table > :not(caption) > * > * {
            padding: .65rem .7rem;
        }

        .badge,
        small,
        .small {
            font-size: .75rem;
        }

        .dataTables_wrapper,
        .select2-results__option,
        .select2-search__field {
            font-size: .84rem;
        }

        .input-group-text {
            font-size: .84rem;
            padding: .55rem .7rem;
        }

        .page-content {
            padding: 1.25rem;
        }
    </style>
    @stack('styles')
</head>

<body>

    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="brand">
            <img src="{{ asset('logo/logo.png') }}" width="40" alt="PayRoll Manager">
        </div>
        @can('dashboard.view')
            <div class="nav-section">Main</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        @endcan

        @canany(['company.view', 'departments.view', 'designations.view'])
            @php
                $companyMenuOpen = request()->routeIs('company.*', 'departments.*', 'designations.*');
            @endphp
            <button class="sidebar-group-toggle {{ $companyMenuOpen ? 'active' : '' }}" type="button"
                data-bs-toggle="collapse" data-bs-target="#companyMenu" aria-expanded="{{ $companyMenuOpen ? 'true' : 'false' }}">
                <i class="bi bi-building"></i> Company Master
                <i class="bi bi-chevron-down chevron"></i>
            </button>
            <div id="companyMenu" class="collapse sidebar-submenu {{ $companyMenuOpen ? 'show' : '' }}" data-sidebar-group>
                @can('company.view')
                    <a href="{{ route('company.profile') }}" class="nav-link {{ request()->routeIs('company.profile*') ? 'active' : '' }}">
                        <i class="bi bi-building"></i> Company Profile
                    </a>
                @endcan
                @can('departments.view')
                    <a href="{{ route('company.departments') }}" class="nav-link {{ request()->routeIs('company.departments*') ? 'active' : '' }}">
                        <i class="bi bi-diagram-3"></i> Departments
                    </a>
                @endcan
                @can('designations.view')
                    <a href="{{ route('company.designations') }}" class="nav-link {{ request()->routeIs('company.designations*') ? 'active' : '' }}">
                        <i class="bi bi-briefcase"></i> Designations
                    </a>
                @endcan
            </div>
        @endcanany

        @canany(['employees.view', 'employees.create', 'employees.import'])
            @php
                $employeeMenuOpen = request()->routeIs('employees.*');
            @endphp
            <button class="sidebar-group-toggle {{ $employeeMenuOpen ? 'active' : '' }}" type="button"
                data-bs-toggle="collapse" data-bs-target="#employeeMenu" aria-expanded="{{ $employeeMenuOpen ? 'true' : 'false' }}">
                <i class="bi bi-people"></i> Employees
                <i class="bi bi-chevron-down chevron"></i>
            </button>
            <div id="employeeMenu" class="collapse sidebar-submenu {{ $employeeMenuOpen ? 'show' : '' }}" data-sidebar-group>
                @can('employees.view')
                    <a href="{{ route('employees.index') }}" class="nav-link {{ request()->routeIs('employees.index', 'employees.show', 'employees.edit', 'employees.salary') ? 'active' : '' }}">
                        <i class="bi bi-people"></i> All Employees
                    </a>
                @endcan
                @can('employees.create')
                    <a href="{{ route('employees.create') }}" class="nav-link {{ request()->routeIs('employees.create') ? 'active' : '' }}">
                        <i class="bi bi-person-plus"></i> Add Employee
                    </a>
                @endcan
                @can('employees.import')
                    <a href="{{ route('employees.import.form') }}" class="nav-link {{ request()->routeIs('employees.import.*') ? 'active' : '' }}">
                        <i class="bi bi-upload"></i> Bulk Import
                    </a>
                @endcan
                @can('employees.view')
                    <a href="{{ route('employees.exited.report') }}" class="nav-link {{ request()->routeIs('employees.exited.*') ? 'active' : '' }}">
                        <i class="bi bi-person-dash"></i> Exited Employees
                    </a>
                @endcan
            </div>
        @endcanany

        @canany(['payroll.process', 'payroll.bulk', 'payroll.custom', 'payroll.view'])
            @php
                $payrollMenuOpen = request()->routeIs(
                    'payroll.process',
                    'payroll.bulk*',
                    'payroll.custom-payment*',
                    'payroll.history*',
                    'payroll.slip',
                    'payroll.download-template'
                );
            @endphp
            <button class="sidebar-group-toggle {{ $payrollMenuOpen ? 'active' : '' }}" type="button"
                data-bs-toggle="collapse" data-bs-target="#payrollMenu" aria-expanded="{{ $payrollMenuOpen ? 'true' : 'false' }}">
                <i class="bi bi-calculator"></i> Payroll
                <i class="bi bi-chevron-down chevron"></i>
            </button>
            <div id="payrollMenu" class="collapse sidebar-submenu {{ $payrollMenuOpen ? 'show' : '' }}" data-sidebar-group>
                @can('payroll.process')
                    <a href="{{ route('payroll.process') }}" class="nav-link {{ request()->routeIs('payroll.process') ? 'active' : '' }}">
                        <i class="bi bi-calculator"></i> Process Payroll
                    </a>
                @endcan
                @can('payroll.bulk')
                    <a href="{{ route('payroll.bulk') }}" class="nav-link {{ request()->routeIs('payroll.bulk', 'payroll.bulk.*', 'payroll.download-template') ? 'active' : '' }}">
                        <i class="bi bi-lightning"></i> Bulk Payroll
                    </a>
                @endcan
                @can('payroll.custom')
                    <a href="{{ route('payroll.custom-payment') }}" class="nav-link {{ request()->routeIs('payroll.custom-payment*') ? 'active' : '' }}">
                        <i class="bi bi-wallet2"></i> Custom Salary Payment
                    </a>
                @endcan
                @can('payroll.view')
                    <a href="{{ route('payroll.history') }}" class="nav-link {{ request()->routeIs('payroll.history*', 'payroll.slip') ? 'active' : '' }}">
                        <i class="bi bi-clock-history"></i> Payroll History
                    </a>
                @endcan
            </div>
        @endcanany

        @canany(['reports.view', 'wps.view', 'outstanding.view'])
            @php
                $reportsMenuOpen = request()->routeIs(
                    'payroll.reports',
                    'payroll.export.excel',
                    'payroll.wps*',
                    'payroll.outstanding.*'
                );
            @endphp
            <button class="sidebar-group-toggle {{ $reportsMenuOpen ? 'active' : '' }}" type="button"
                data-bs-toggle="collapse" data-bs-target="#reportsMenu" aria-expanded="{{ $reportsMenuOpen ? 'true' : 'false' }}">
                <i class="bi bi-bar-chart"></i> Reports
                <i class="bi bi-chevron-down chevron"></i>
            </button>
            <div id="reportsMenu" class="collapse sidebar-submenu {{ $reportsMenuOpen ? 'show' : '' }}" data-sidebar-group>
                @can('reports.view')
                    <a href="{{ route('payroll.reports') }}" class="nav-link {{ request()->routeIs('payroll.reports', 'payroll.export.excel') ? 'active' : '' }}">
                        <i class="bi bi-bar-chart"></i> Payroll Reports
                    </a>
                @endcan
                @can('wps.view')
                    <a href="{{ route('payroll.wps') }}" class="nav-link {{ request()->routeIs('payroll.wps*') ? 'active' : '' }}">
                        <i class="bi bi-bank"></i> WPS Report
                    </a>
                @endcan
                @can('outstanding.view')
                    <a href="{{ route('payroll.outstanding.index') }}" class="nav-link {{ request()->routeIs('payroll.outstanding.*') ? 'active' : '' }}">
                        <i class="bi bi-exclamation-diamond"></i> Outstanding Salary
                    </a>
                @endcan
            </div>
        @endcanany

        @can('advances.view')
            <a href="{{ route('advances.index') }}" class="nav-link {{ request()->routeIs('advances.*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> Advance Payments
            </a>
        @endcan

        @can('vehicles.index')
            <a href="{{ route('vehicles.index') }}" class="nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                <i class="bi bi-truck-front"></i> Vehicle Master
            </a>
        @endcan

        @can('documents.view')
            <a href="{{ route('employee-documents') }}" class="nav-link {{ request()->routeIs('employee-documents*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-text"></i> All Employee Documents
            </a>
        @endcan

        @canany(['users.manage', 'permissions.manage', 'settings.manage', 'activity_logs.view'])
            @php
                $adminMenuOpen = request()->routeIs('users.*', 'permissions.*', 'settings*', 'activity-logs');
            @endphp
            <button class="sidebar-group-toggle {{ $adminMenuOpen ? 'active' : '' }}" type="button"
                data-bs-toggle="collapse" data-bs-target="#adminMenu" aria-expanded="{{ $adminMenuOpen ? 'true' : 'false' }}">
                <i class="bi bi-shield-lock"></i> Administration
                <i class="bi bi-chevron-down chevron"></i>
            </button>
            <div id="adminMenu" class="collapse sidebar-submenu {{ $adminMenuOpen ? 'show' : '' }}" data-sidebar-group>
                @can('users.manage')
                    <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <i class="bi bi-shield-person"></i> Users
                    </a>
                @endcan
                @can('permissions.manage')
                    <a href="{{ route('permissions.roles.index') }}" class="nav-link {{ request()->routeIs('permissions.*') ? 'active' : '' }}">
                        <i class="bi bi-shield-check"></i> Permission Master
                    </a>
                @endcan
                @can('settings.manage')
                    <a href="{{ route('settings') }}" class="nav-link {{ request()->routeIs('settings*') ? 'active' : '' }}">
                        <i class="bi bi-gear"></i> Settings
                    </a>
                @endcan
                @can('activity_logs.view')
                    <a href="{{ route('activity-logs') }}" class="nav-link {{ request()->routeIs('activity-logs') ? 'active' : '' }}">
                        <i class="bi bi-journal-text"></i> Activity Logs
                    </a>
                @endcan
            </div>
        @endcanany
    </nav>


    <!-- Main -->
    <div id="main">
        <!-- Topbar -->
        <div class="topbar d-flex align-items-center justify-content-between">
            <button class="btn btn-sm d-md-none me-2"
                onclick="document.getElementById('sidebar').classList.toggle('open')">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="fw-semibold text-muted">@yield('title', 'Dashboard')</div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-light text-dark border">
                    <i class="bi bi-person-circle me-1"></i>
                    {{ auth()->user()->name }}
                    <span class="ms-1 text-muted small">({{ auth()->user()->role_label }})</span>
                </span>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>
        </div>

        <!-- Page Content -->
        <div class="page-content">
            @yield('content')
        </div>
    </div>

    @php
        $flashToasts = [];

        if (session('success')) {
            $flashToasts[] = [
                'type' => 'success',
                'title' => 'Success',
                'message' => session('success'),
            ];
        }

        if (session('error')) {
            $flashToasts[] = [
                'type' => 'error',
                'title' => 'Error',
                'message' => session('error'),
            ];
        }

        if (session('warning')) {
            $flashToasts[] = [
                'type' => 'warning',
                'title' => 'Warning',
                'message' => session('warning'),
            ];
        }

        if (session('info')) {
            $flashToasts[] = [
                'type' => 'info',
                'title' => 'Info',
                'message' => session('info'),
            ];
        }

        if (session('status')) {
            $flashToasts[] = [
                'type' => 'success',
                'title' => 'Status',
                'message' => session('status'),
            ];
        }

        foreach ($errors->all() as $error) {
            $flashToasts[] = [
                'type' => 'error',
                'title' => 'Validation error',
                'message' => $error,
            ];
        }
    @endphp
    <script>
        window.__FLASH_TOASTS = @json($flashToasts);
    </script>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        (function($) {
            function initializeSelect2(root) {
                const $root = root ? $(root) : $(document);
                const $selects = $root.is('select') ? $root : $root.find('select');

                $selects
                    .not('[data-no-select2]')
                    .not('.dataTables_length select')
                    .not('.select2-hidden-accessible')
                    .each(function() {
                        const $select = $(this);
                        const $modal = $select.closest('.modal');
                        const emptyOption = $select.find('option[value=""]').first();
                        const placeholder = $select.data('placeholder')
                            || (emptyOption.length ? emptyOption.text().trim() : 'Search and select');

                        $select.select2({
                            width: '100%',
                            placeholder: placeholder,
                            allowClear: !$select.prop('required') && emptyOption.length > 0,
                            minimumResultsForSearch: 0,
                            dropdownParent: $modal.length ? $modal : $(document.body)
                        });
                    });
            }

            $(function() {
                initializeSelect2(document);

                const observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        mutation.addedNodes.forEach(function(node) {
                            if (node.nodeType === Node.ELEMENT_NODE) {
                                initializeSelect2(node);
                            }
                        });
                    });
                });

                observer.observe(document.body, {
                    childList: true,
                    subtree: true
                });
            });

            window.initializeSelect2 = initializeSelect2;
        })(jQuery);
    </script>
    <script>
        document.querySelectorAll('#sidebar [data-sidebar-group]').forEach(function(group) {
            group.addEventListener('show.bs.collapse', function() {
                document.querySelectorAll('#sidebar [data-sidebar-group].show').forEach(function(openGroup) {
                    if (openGroup !== group) {
                        bootstrap.Collapse.getOrCreateInstance(openGroup, { toggle: false }).hide();
                    }
                });
            });
        });
    </script>

    @stack('scripts')
</body>

</html>
