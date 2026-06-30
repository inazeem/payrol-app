<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HmrcController;
use App\Http\Controllers\DashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Payroll System Routes (Protected)
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');
    
    // Payroll Dashboard
    Route::get('/payroll', function () {
        return Inertia::render('Payroll/Dashboard');
    })->name('payroll.dashboard');
    
    // Employee Routes - Views
    Route::get('/employees', function () {
        return Inertia::render('Employees/Index');
    })->name('employees.index');
    
    Route::get('/employees/create', function () {
        return Inertia::render('Employees/Create');
    })->name('employees.create');
    
    Route::get('/employees/{employee}', function ($employee) {
        return Inertia::render('Employees/Show', ['employeeId' => $employee]);
    })->name('employees.show');
    
    Route::get('/employees/{employee}/edit', function ($employee) {
        return Inertia::render('Employees/Edit', ['employeeId' => $employee]);
    })->name('employees.edit');
    
    // Employee Routes - Actions
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    
    // Payroll Routes - Views
    Route::get('/payrolls', function () {
        return Inertia::render('Payrolls/Index');
    })->name('payrolls.index');
    
    Route::get('/payrolls/create', function () {
        return Inertia::render('Payrolls/Create');
    })->name('payrolls.create');
    
    Route::get('/payrolls/{payroll}', function ($payroll) {
        return Inertia::render('Payrolls/Show', ['payrollId' => $payroll]);
    })->name('payrolls.show');
    
    // Payroll Routes - Actions
    Route::post('/payrolls', [PayrollController::class, 'store'])->name('payrolls.store');
    Route::put('/payrolls/{payroll}', [PayrollController::class, 'update'])->name('payrolls.update');
    Route::delete('/payrolls/{payroll}', [PayrollController::class, 'destroy'])->name('payrolls.destroy');
    
    // HMRC Routes - Views
    Route::get('/hmrc', function () {
        return Inertia::render('Hmrc/Index');
    })->name('hmrc.index');
    
    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// API Routes for Payroll System
Route::prefix('api')->middleware(['web', 'auth', 'verified'])->group(function () {
    
    // Dashboard routes
    Route::get('dashboard/stats', [DashboardController::class, 'getStats']);
    Route::get('dashboard/payroll-summary', [DashboardController::class, 'getPayrollSummary']);
    Route::get('dashboard/employee-stats', [DashboardController::class, 'getEmployeeStats']);
    Route::get('dashboard/hmrc-stats', [DashboardController::class, 'getHmrcStats']);
    
    // Employee routes (API only - no named routes to avoid conflicts)
    Route::get('employees', [EmployeeController::class, 'index']);
    Route::post('employees', [EmployeeController::class, 'store']);
    Route::get('employees/{employee}', [EmployeeController::class, 'show']);
    Route::put('employees/{employee}', [EmployeeController::class, 'update']);
    Route::patch('employees/{employee}', [EmployeeController::class, 'update']);
    Route::delete('employees/{employee}', [EmployeeController::class, 'destroy']);
    Route::post('employees/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus']);
    Route::get('employees/statistics', [EmployeeController::class, 'statistics']);
    
    // Payroll routes (API only - no named routes to avoid conflicts)
    Route::get('payrolls', [PayrollController::class, 'index']);
    Route::post('payrolls', [PayrollController::class, 'store']);
    Route::get('payrolls/{payroll}', [PayrollController::class, 'show']);
    Route::put('payrolls/{payroll}', [PayrollController::class, 'update']);
    Route::patch('payrolls/{payroll}', [PayrollController::class, 'update']);
    Route::delete('payrolls/{payroll}', [PayrollController::class, 'destroy']);
    Route::post('payrolls/calculate', [PayrollController::class, 'calculate']);
    Route::post('payrolls/bulk-calculate', [PayrollController::class, 'bulkCalculate']);
    Route::get('payrolls/summary/{pay_period}', [PayrollController::class, 'summary']);
    Route::get('payrolls/{id}/payslip', [PayrollController::class, 'generatePayslip']);
    
    // HMRC routes
    Route::prefix('hmrc')->group(function () {
        Route::get('auth-url', [HmrcController::class, 'getAuthUrl']);
        Route::post('callback', [HmrcController::class, 'handleCallback']);
        Route::post('submit-fps', [HmrcController::class, 'submitFPS']);
        Route::post('submit-eps', [HmrcController::class, 'submitEPS']);
        Route::get('submissions', [HmrcController::class, 'getSubmissions']);
        Route::get('submissions/{id}/status', [HmrcController::class, 'checkStatus']);
        Route::post('submissions/{id}/retry', [HmrcController::class, 'retrySubmission']);
    });
    
    // Test route for payroll calculation
    Route::get('test-payroll', function () {
        $payrollService = app(\App\Services\PayrollService::class);
        $employee = \App\Models\Employee::first();
        
        if (!$employee) {
            return response()->json(['error' => 'No employees found. Please run seeders first.']);
        }
        
        try {
            $payroll = $payrollService->calculatePayroll(
                $employee, 
                '2024-12', 
                \Carbon\Carbon::now()
            );
            
            return response()->json([
                'employee' => $employee->full_name,
                'gross_pay' => $payroll->gross_pay,
                'income_tax' => $payroll->income_tax,
                'employee_ni' => $payroll->employee_ni,
                'net_pay' => $payroll->net_pay,
                'calculation_details' => $payroll->calculation_details
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    });
});

// HMRC API routes
Route::prefix('api/hmrc')->group(function () {
    Route::get('/submissions', [HmrcController::class, 'index']);
    Route::get('/statistics', [HmrcController::class, 'statistics']);
    Route::post('/submit-fps', [HmrcController::class, 'submitFps']);
    Route::post('/submit-eps', [HmrcController::class, 'submitEps']);
    Route::get('/submissions/{id}/download-xml', [HmrcController::class, 'downloadSubmissionXml']);
    Route::get('/submissions/{id}/download-response', [HmrcController::class, 'downloadSubmissionResponse']);
    Route::get('/submissions/{id}/status', [HmrcController::class, 'checkStatus']);
    Route::post('/submissions/{id}/retry', [HmrcController::class, 'retry']);
    Route::get('/test-connection', [HmrcController::class, 'testConnection']);
    
    // OAuth routes for real API
    Route::get('/auth-url', [HmrcController::class, 'getAuthUrl']);
    Route::get('/callback', [HmrcController::class, 'handleCallback']);
    Route::post('/clear-auth', [HmrcController::class, 'clearAuth']);
    Route::post('/test-rti', [HmrcController::class, 'testRtiSubmission']);
});

// Test route for HMRC configuration (no auth required)
Route::get('/test-hmrc-config', function () {
    $baseUrl = rtrim((string) config('services.hmrc.base_url'), '/');
    $submissionEndpoint = config('services.hmrc.submission_url');
    $pollEndpoint = config('services.hmrc.poll_url');

    if (empty($submissionEndpoint)) {
        $submissionEndpoint = str_contains($baseUrl, 'transaction-engine.tax.service.gov.uk')
            ? $baseUrl . '/submission'
            : $baseUrl . '/transaction-engine/submission';
    }

    if (empty($pollEndpoint)) {
        $pollEndpoint = str_contains($baseUrl, 'transaction-engine.tax.service.gov.uk')
            ? $baseUrl . '/poll'
            : $baseUrl . '/transaction-engine/poll';
    }

    return response()->json([
        'sandbox_mode' => config('services.hmrc.sandbox_mode'),
        'base_url' => $baseUrl,
        'submission_method' => 'RTI XML',
        'authorization_status' => [
            'required' => false, // RTI doesn't use OAuth
            'authorized' => true, // RTI uses XML with IRMark
            'base_url' => $baseUrl,
            'submission_url' => $submissionEndpoint,
            'poll_url' => $pollEndpoint,
            'message' => config('services.hmrc.sandbox_mode') 
                ? 'Demo mode - RTI XML simulation' 
                : 'RTI XML submissions to Government Gateway'
        ],
        'endpoints' => [
            'submission' => $submissionEndpoint,
            'polling' => $pollEndpoint
        ]
    ]);
});

// Simple RTI test route (no auth required)
Route::post('/test-rti-simple', function () {
    try {
        return response()->json([
            'message' => 'Basic route works',
            'timestamp' => now()->toISOString(),
            'config_test' => config('services.hmrc.base_url')
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Basic test failed',
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

// RTI Service test route
Route::post('/test-rti-service', function () {
    try {
        $rtiService = new \App\Services\RtiSubmissionService();
        
        // Sample employee data for testing
        $employees = [
            [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'national_insurance_number' => 'AB123456C',
                'employee_number' => 'EMP001',
                'tax_code' => '1257L',
                'gross_pay' => 3000.00,
                'tax_deducted' => 400.00,
                'employee_ni' => 240.00,
                'employer_ni' => 276.00
            ]
        ];
        
        $payDate = now()->format('Y-m-d');
        
        // Submit FPS using RTI service
        $result = $rtiService->submitFps($employees, $payDate);
        
        return response()->json([
            'message' => 'RTI test submission completed',
            'result' => $result,
            'xml_generated' => true,
            'irmark_added' => true,
            'submission_method' => 'RTI XML to Government Gateway'
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'RTI submission failed',
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

require __DIR__.'/auth.php';
