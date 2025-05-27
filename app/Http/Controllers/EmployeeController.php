<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees
     */
    public function index(Request $request)
    {
        $query = Employee::query();

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $employees = $query->orderBy('last_name')->orderBy('first_name')->get();

        return response()->json([
            'success' => true,
            'data' => $employees
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created employee
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_number' => 'required|string|unique:employees',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees',
            'date_of_birth' => 'required|date',
            'national_insurance_number' => 'required|string|unique:employees',
            'tax_code' => 'required|string',
            'annual_salary' => 'required|numeric|min:0',
            'employment_type' => 'required|in:full_time,part_time,contract',
            'start_date' => 'required|date',
            'title' => 'nullable|string',
            'phone' => 'nullable|string',
            'address' => 'nullable|string',
            'postcode' => 'nullable|string',
            'hourly_rate' => 'nullable|numeric|min:0',
            'end_date' => 'nullable|date|after:start_date',
            'bank_name' => 'nullable|string',
            'bank_account_number' => 'nullable|string',
            'bank_sort_code' => 'nullable|string',
            'pension_opted_out' => 'boolean',
            'pension_contribution_percentage' => 'nullable|numeric|min:0|max:100',
            'emergency_contact' => 'nullable|array'
        ]);

        try {
            $employee = Employee::create($request->all());

            // Check if this is an API request (has /api/ in the URL or expects JSON)
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $employee,
                    'message' => 'Employee created successfully'
                ], 201);
            }

            // For Inertia requests, redirect with success message
            return redirect()->route('employees.index')->with('success', 'Employee created successfully');

        } catch (\Exception $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error creating employee: ' . $e->getMessage()
                ], 400);
            }

            return back()->withErrors(['error' => 'Error creating employee: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified employee
     */
    public function show(string $id)
    {
        try {
            $employee = Employee::with(['payrolls' => function($query) {
                $query->orderBy('pay_date', 'desc')->limit(10);
            }])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $employee
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found'
            ], 404);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified employee
     */
    public function update(Request $request, string $id)
    {
        try {
            $employee = Employee::findOrFail($id);

            $request->validate([
                'employee_number' => ['required', 'string', Rule::unique('employees')->ignore($employee->id)],
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'email' => ['required', 'email', Rule::unique('employees')->ignore($employee->id)],
                'date_of_birth' => 'required|date',
                'national_insurance_number' => ['required', 'string', Rule::unique('employees')->ignore($employee->id)],
                'tax_code' => 'required|string',
                'annual_salary' => 'required|numeric|min:0',
                'employment_type' => 'required|in:full_time,part_time,contract',
                'start_date' => 'required|date',
                'title' => 'nullable|string',
                'phone' => 'nullable|string',
                'address' => 'nullable|string',
                'postcode' => 'nullable|string',
                'hourly_rate' => 'nullable|numeric|min:0',
                'end_date' => 'nullable|date|after:start_date',
                'bank_name' => 'nullable|string',
                'bank_account_number' => 'nullable|string',
                'bank_sort_code' => 'nullable|string',
                'is_active' => 'boolean',
                'pension_opted_out' => 'boolean',
                'pension_contribution_percentage' => 'nullable|numeric|min:0|max:100',
                'emergency_contact' => 'nullable|array'
            ]);

            $employee->update($request->all());

            // Check if this is an API request
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $employee,
                    'message' => 'Employee updated successfully'
                ]);
            }

            // For Inertia requests, redirect with success message
            return redirect()->route('employees.index')->with('success', 'Employee updated successfully');

        } catch (\Exception $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error updating employee: ' . $e->getMessage()
                ], 400);
            }

            return back()->withErrors(['error' => 'Error updating employee: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified employee
     */
    public function destroy(string $id)
    {
        try {
            $employee = Employee::findOrFail($id);

            // Check if employee has payroll records
            if ($employee->payrolls()->exists()) {
                if (request()->is('api/*') || request()->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot delete employee with existing payroll records. Consider deactivating instead.'
                    ], 400);
                }

                return back()->withErrors(['error' => 'Cannot delete employee with existing payroll records. Consider deactivating instead.']);
            }

            $employee->delete();

            // Check if this is an API request
            if (request()->is('api/*') || request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Employee deleted successfully'
                ]);
            }

            // For Inertia requests, redirect with success message
            return redirect()->route('employees.index')->with('success', 'Employee deleted successfully');

        } catch (\Exception $e) {
            if (request()->is('api/*') || request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error deleting employee: ' . $e->getMessage()
                ], 400);
            }

            return back()->withErrors(['error' => 'Error deleting employee: ' . $e->getMessage()]);
        }
    }

    /**
     * Toggle employee active status
     */
    public function toggleStatus(string $id)
    {
        try {
            $employee = Employee::findOrFail($id);
            $employee->is_active = !$employee->is_active;
            $employee->save();

            return response()->json([
                'success' => true,
                'data' => $employee,
                'message' => 'Employee status updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating employee status: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get employee statistics
     */
    public function statistics()
    {
        try {
            $stats = [
                'total' => Employee::count(),
                'active' => Employee::where('is_active', true)->count(),
                'inactive' => Employee::where('is_active', false)->count(),
                'by_employment_type' => Employee::selectRaw('employment_type, COUNT(*) as count')
                                              ->groupBy('employment_type')
                                              ->get(),
                'salary_ranges' => [
                    'under_20k' => Employee::where('annual_salary', '<', 20000)->count(),
                    '20k_40k' => Employee::whereBetween('annual_salary', [20000, 40000])->count(),
                    '40k_60k' => Employee::whereBetween('annual_salary', [40000, 60000])->count(),
                    'over_60k' => Employee::where('annual_salary', '>', 60000)->count(),
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving statistics: ' . $e->getMessage()
            ], 400);
        }
    }
}
