<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\PayrollService;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class PayrollController extends Controller
{
    protected PayrollService $payrollService;

    public function __construct(PayrollService $payrollService)
    {
        $this->payrollService = $payrollService;
    }

    /**
     * Display a listing of payroll records
     */
    public function index(Request $request)
    {
        $query = Payroll::with('employee');

        // Filter by pay period if provided
        if ($request->has('pay_period')) {
            $query->where('pay_period', $request->pay_period);
        }

        // Filter by employee if provided
        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $payrolls = $query->orderBy('pay_date', 'desc')->paginate(15);
        $employees = Employee::active()->get();

        return response()->json([
            'payrolls' => $payrolls,
            'employees' => $employees
        ]);
    }

    /**
     * Calculate payroll for a specific employee and period
     */
    public function calculate(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'pay_period' => 'required|string',
            'pay_date' => 'required|date'
        ]);

        try {
            $employee = Employee::findOrFail($request->employee_id);
            $payDate = Carbon::parse($request->pay_date);
            
            $payroll = $this->payrollService->calculatePayroll(
                $employee, 
                $request->pay_period, 
                $payDate
            );

            return response()->json([
                'success' => true,
                'payroll' => $payroll,
                'message' => 'Payroll calculated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error calculating payroll: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Store a newly calculated payroll
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'pay_period' => 'required|string',
            'pay_date' => 'required|date'
        ]);

        try {
            $employee = Employee::findOrFail($request->employee_id);
            $payDate = Carbon::parse($request->pay_date);
            
            // Check if payroll already exists for this period
            $existingPayroll = Payroll::where('employee_id', $employee->id)
                                    ->where('pay_period', $request->pay_period)
                                    ->first();

            if ($existingPayroll) {
                if ($request->is('api/*') || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Payroll already exists for this employee and period'
                    ], 400);
                }

                return back()->withErrors(['error' => 'Payroll already exists for this employee and period']);
            }

            $payroll = $this->payrollService->calculatePayroll(
                $employee, 
                $request->pay_period, 
                $payDate
            );

            $payroll->is_processed = true;
            $payroll->save();

            // Check if this is an API request
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'payroll' => $payroll->load('employee'),
                    'message' => 'Payroll created successfully'
                ], 201);
            }

            // For Inertia requests, redirect with success message
            return redirect()->route('payrolls.index')->with('success', 'Payroll created successfully');

        } catch (\Exception $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error creating payroll: ' . $e->getMessage()
                ], 400);
            }

            return back()->withErrors(['error' => 'Error creating payroll: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified payroll record
     */
    public function show(string $id)
    {
        try {
            $payroll = Payroll::with('employee')->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'payroll' => $payroll
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payroll not found'
            ], 404);
        }
    }

    /**
     * Generate payslip PDF
     */
    public function generatePayslip(string $id)
    {
        try {
            $payroll = Payroll::with('employee')->findOrFail($id);
            
            $pdf = Pdf::loadView('payslip', compact('payroll'));
            
            return $pdf->download('payslip-' . $payroll->employee->employee_number . '-' . $payroll->pay_period . '.pdf');

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating payslip: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Bulk calculate payroll for all eligible employees
     */
    public function bulkCalculate(Request $request)
    {
        $request->validate([
            'pay_period' => 'required|string',
            'pay_date' => 'required|date'
        ]);

        try {
            $payDate = Carbon::parse($request->pay_date);
            $employees = Employee::eligibleForPayroll()->get();
            $results = [];

            foreach ($employees as $employee) {
                try {
                    // Check if payroll already exists
                    $existingPayroll = Payroll::where('employee_id', $employee->id)
                                            ->where('pay_period', $request->pay_period)
                                            ->first();

                    if ($existingPayroll) {
                        $results[] = [
                            'employee' => $employee->full_name,
                            'status' => 'skipped',
                            'message' => 'Payroll already exists'
                        ];
                        continue;
                    }

                    $payroll = $this->payrollService->calculatePayroll(
                        $employee, 
                        $request->pay_period, 
                        $payDate
                    );

                    $payroll->is_processed = true;
                    $payroll->save();

                    $results[] = [
                        'employee' => $employee->full_name,
                        'status' => 'success',
                        'payroll_id' => $payroll->id,
                        'net_pay' => $payroll->net_pay
                    ];

                } catch (\Exception $e) {
                    $results[] = [
                        'employee' => $employee->full_name,
                        'status' => 'error',
                        'message' => $e->getMessage()
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'results' => $results,
                'message' => 'Bulk payroll calculation completed'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error in bulk calculation: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get payroll summary for a period
     */
    public function summary(Request $request)
    {
        $request->validate([
            'pay_period' => 'required|string'
        ]);

        try {
            $payrolls = Payroll::where('pay_period', $request->pay_period)
                              ->where('is_processed', true)
                              ->get();

            $summary = [
                'total_employees' => $payrolls->count(),
                'total_gross_pay' => $payrolls->sum('gross_pay'),
                'total_net_pay' => $payrolls->sum('net_pay'),
                'total_tax' => $payrolls->sum('income_tax'),
                'total_employee_ni' => $payrolls->sum('employee_ni'),
                'total_employer_ni' => $payrolls->sum('employer_ni'),
                'total_employee_pension' => $payrolls->sum('employee_pension'),
                'total_employer_pension' => $payrolls->sum('employer_pension'),
                'total_employer_cost' => $payrolls->sum('gross_pay') + 
                                       $payrolls->sum('employer_ni') + 
                                       $payrolls->sum('employer_pension')
            ];

            return response()->json([
                'success' => true,
                'summary' => $summary,
                'pay_period' => $request->pay_period
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating summary: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Remove the specified payroll record
     */
    public function destroy(string $id)
    {
        try {
            $payroll = Payroll::findOrFail($id);
            
            if ($payroll->is_submitted_to_hmrc) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete payroll that has been submitted to HMRC'
                ], 400);
            }

            $payroll->delete();

            return response()->json([
                'success' => true,
                'message' => 'Payroll deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting payroll: ' . $e->getMessage()
            ], 400);
        }
    }
}
