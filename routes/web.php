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
    Route::get('/auth-url', [HmrcController::class, 'getAuthUrl']);
    Route::post('/callback', [HmrcController::class, 'handleCallback']);
    Route::post('/submit-fps', [HmrcController::class, 'submitFps']);
    Route::post('/submit-eps', [HmrcController::class, 'submitEps']);
    Route::get('/submissions', [HmrcController::class, 'getSubmissions']);
    Route::get('/submissions/{id}/status', [HmrcController::class, 'checkStatus']);
    Route::post('/submissions/{id}/retry', [HmrcController::class, 'retrySubmission']);
    Route::get('/test-connection', [HmrcController::class, 'testConnection']);
});

require __DIR__.'/auth.php';
