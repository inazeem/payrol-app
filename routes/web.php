<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HmrcController;

Route::get('/', function () {
    return view('welcome');
});

// API Routes for Payroll System
Route::prefix('api')->group(function () {
    
    // Employee routes
    Route::apiResource('employees', EmployeeController::class);
    
    // Payroll routes
    Route::apiResource('payrolls', PayrollController::class);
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
