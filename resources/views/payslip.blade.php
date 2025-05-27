<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - {{ $payroll->employee->full_name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        .payslip-title {
            font-size: 18px;
            margin-top: 10px;
            color: #666;
        }
        .employee-details {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .employee-left, .employee-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .detail-row {
            margin-bottom: 8px;
        }
        .label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        .payroll-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .payroll-table th,
        .payroll-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        .payroll-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .amount {
            text-align: right;
        }
        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        .summary {
            display: table;
            width: 100%;
            margin-top: 30px;
        }
        .summary-left, .summary-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .net-pay {
            font-size: 16px;
            font-weight: bold;
            color: #2c5aa0;
            border: 2px solid #2c5aa0;
            padding: 15px;
            text-align: center;
            margin-top: 20px;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ config('app.name', 'Payroll System') }}</div>
        <div class="payslip-title">PAYSLIP</div>
    </div>

    <div class="employee-details">
        <div class="employee-left">
            <div class="detail-row">
                <span class="label">Employee Name:</span>
                {{ $payroll->employee->full_name }}
            </div>
            <div class="detail-row">
                <span class="label">Employee Number:</span>
                {{ $payroll->employee->employee_number }}
            </div>
            <div class="detail-row">
                <span class="label">Department:</span>
                {{ $payroll->employee->department ?? 'N/A' }}
            </div>
            <div class="detail-row">
                <span class="label">National Insurance:</span>
                {{ $payroll->employee->formatted_ni_number }}
            </div>
        </div>
        <div class="employee-right">
            <div class="detail-row">
                <span class="label">Pay Period:</span>
                {{ $payroll->formatted_pay_period }}
            </div>
            <div class="detail-row">
                <span class="label">Pay Date:</span>
                {{ $payroll->pay_date->format('d/m/Y') }}
            </div>
            <div class="detail-row">
                <span class="label">Tax Code:</span>
                {{ $payroll->tax_code_used }}
            </div>
            <div class="detail-row">
                <span class="label">Tax Year:</span>
                {{ $payroll->calculation_details['tax_calculation']['tax_code'] ?? '2024-25' }}
            </div>
        </div>
    </div>

    <table class="payroll-table">
        <thead>
            <tr>
                <th>Description</th>
                <th class="amount">This Period (£)</th>
                <th class="amount">Year to Date (£)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Basic Salary</td>
                <td class="amount">{{ number_format($payroll->basic_pay, 2) }}</td>
                <td class="amount">{{ number_format($payroll->taxable_pay_to_date, 2) }}</td>
            </tr>
            @if($payroll->overtime_pay > 0)
            <tr>
                <td>Overtime</td>
                <td class="amount">{{ number_format($payroll->overtime_pay, 2) }}</td>
                <td class="amount">-</td>
            </tr>
            @endif
            @if($payroll->bonus > 0)
            <tr>
                <td>Bonus</td>
                <td class="amount">{{ number_format($payroll->bonus, 2) }}</td>
                <td class="amount">-</td>
            </tr>
            @endif
            @if($payroll->allowances > 0)
            <tr>
                <td>Allowances</td>
                <td class="amount">{{ number_format($payroll->allowances, 2) }}</td>
                <td class="amount">-</td>
            </tr>
            @endif
            <tr class="total-row">
                <td><strong>Gross Pay</strong></td>
                <td class="amount"><strong>{{ number_format($payroll->gross_pay, 2) }}</strong></td>
                <td class="amount"><strong>{{ number_format($payroll->taxable_pay_to_date, 2) }}</strong></td>
            </tr>
        </tbody>
    </table>

    <table class="payroll-table">
        <thead>
            <tr>
                <th>Deductions</th>
                <th class="amount">This Period (£)</th>
                <th class="amount">Year to Date (£)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Income Tax</td>
                <td class="amount">{{ number_format($payroll->income_tax, 2) }}</td>
                <td class="amount">{{ number_format($payroll->tax_paid_to_date, 2) }}</td>
            </tr>
            <tr>
                <td>National Insurance</td>
                <td class="amount">{{ number_format($payroll->employee_ni, 2) }}</td>
                <td class="amount">{{ number_format($payroll->ni_paid_to_date, 2) }}</td>
            </tr>
            @if($payroll->employee_pension > 0)
            <tr>
                <td>Pension Contribution</td>
                <td class="amount">{{ number_format($payroll->employee_pension, 2) }}</td>
                <td class="amount">-</td>
            </tr>
            @endif
            @if($payroll->student_loan > 0)
            <tr>
                <td>Student Loan</td>
                <td class="amount">{{ number_format($payroll->student_loan, 2) }}</td>
                <td class="amount">-</td>
            </tr>
            @endif
            @if($payroll->other_deductions > 0)
            <tr>
                <td>Other Deductions</td>
                <td class="amount">{{ number_format($payroll->other_deductions, 2) }}</td>
                <td class="amount">-</td>
            </tr>
            @endif
            <tr class="total-row">
                <td><strong>Total Deductions</strong></td>
                <td class="amount"><strong>{{ number_format($payroll->total_deductions, 2) }}</strong></td>
                <td class="amount"><strong>-</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="net-pay">
        NET PAY: £{{ number_format($payroll->net_pay, 2) }}
    </div>

    <div class="summary">
        <div class="summary-left">
            <h4>Payment Details</h4>
            @if($payroll->employee->hasValidBankDetails())
            <div class="detail-row">
                <span class="label">Bank:</span>
                {{ $payroll->employee->bank_name }}
            </div>
            <div class="detail-row">
                <span class="label">Account:</span>
                ****{{ substr($payroll->employee->bank_account_number, -4) }}
            </div>
            <div class="detail-row">
                <span class="label">Sort Code:</span>
                {{ $payroll->employee->bank_sort_code }}
            </div>
            @else
            <p>Bank details not available</p>
            @endif
        </div>
        <div class="summary-right">
            <h4>Employer Contributions</h4>
            <div class="detail-row">
                <span class="label">Employer NI:</span>
                £{{ number_format($payroll->employer_ni, 2) }}
            </div>
            @if($payroll->employer_pension > 0)
            <div class="detail-row">
                <span class="label">Employer Pension:</span>
                £{{ number_format($payroll->employer_pension, 2) }}
            </div>
            @endif
            <div class="detail-row">
                <span class="label">Total Cost:</span>
                £{{ number_format($payroll->total_employer_cost, 2) }}
            </div>
        </div>
    </div>

    <div class="footer">
        <p>This payslip is computer generated and does not require a signature.</p>
        <p>Generated on {{ now()->format('d/m/Y H:i') }}</p>
    </div>
</body>
</html> 