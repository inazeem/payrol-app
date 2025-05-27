<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\HmrcSubmission;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function getStats()
    {
        $currentMonth = Carbon::now()->format('Y-m');
        
        // Get total employees
        $totalEmployees = Employee::count();
        
        // Get monthly payroll total
        $monthlyPayrolls = Payroll::where('pay_period', 'like', $currentMonth . '%')
                                 ->sum('gross_pay');
        
        // Get HMRC submission counts
        $pendingSubmissions = HmrcSubmission::where('status', 'pending')->count();
        $failedSubmissions = HmrcSubmission::where('status', 'failed')->count();
        
        // Get recent payroll activity
        $recentActivity = Payroll::with('employee')
                                ->orderBy('created_at', 'desc')
                                ->limit(10)
                                ->get();
        
        return response()->json([
            'success' => true,
            'data' => [
                'total_employees' => $totalEmployees,
                'monthly_payroll' => $monthlyPayrolls,
                'pending_submissions' => $pendingSubmissions,
                'failed_submissions' => $failedSubmissions,
                'recent_activity' => $recentActivity
            ]
        ]);
    }
    
    /**
     * Get payroll summary for a specific period
     */
    public function getPayrollSummary(Request $request)
    {
        $period = $request->get('period', Carbon::now()->format('Y-m'));
        
        $payrolls = Payroll::with('employee')
                          ->where('pay_period', 'like', $period . '%')
                          ->get();
        
        $summary = [
            'total_employees' => $payrolls->count(),
            'total_gross_pay' => $payrolls->sum('gross_pay'),
            'total_net_pay' => $payrolls->sum('net_pay'),
            'total_tax' => $payrolls->sum('income_tax'),
            'total_ni' => $payrolls->sum('employee_ni'),
            'total_pension' => $payrolls->sum('employee_pension'),
            'processed_count' => $payrolls->where('is_processed', true)->count(),
            'pending_count' => $payrolls->where('is_processed', false)->count()
        ];
        
        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }
    
    /**
     * Get employee statistics
     */
    public function getEmployeeStats()
    {
        $activeEmployees = Employee::where('is_active', true)->count();
        $inactiveEmployees = Employee::where('is_active', false)->count();
        $totalEmployees = Employee::count();
        
        // Get employees by employment type
        $employmentTypes = Employee::selectRaw('employment_type, COUNT(*) as count')
                                 ->where('is_active', true)
                                 ->groupBy('employment_type')
                                 ->get();
        
        // Get salary distribution
        $salaryRanges = [
            'under_20k' => Employee::where('annual_salary', '<', 20000)->count(),
            '20k_40k' => Employee::whereBetween('annual_salary', [20000, 40000])->count(),
            '40k_60k' => Employee::whereBetween('annual_salary', [40000, 60000])->count(),
            'over_60k' => Employee::where('annual_salary', '>', 60000)->count(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => [
                'active_employees' => $activeEmployees,
                'inactive_employees' => $inactiveEmployees,
                'total_employees' => $totalEmployees,
                'employment_types' => $employmentTypes,
                'salary_ranges' => $salaryRanges
            ]
        ]);
    }
    
    /**
     * Get HMRC submission statistics
     */
    public function getHmrcStats()
    {
        $submissions = HmrcSubmission::selectRaw('status, COUNT(*) as count')
                                   ->groupBy('status')
                                   ->get();
        
        $recentSubmissions = HmrcSubmission::orderBy('created_at', 'desc')
                                         ->limit(5)
                                         ->get();
        
        return response()->json([
            'success' => true,
            'data' => [
                'submission_counts' => $submissions,
                'recent_submissions' => $recentSubmissions
            ]
        ]);
    }
} 