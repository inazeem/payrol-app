# 🚀 Simple RTI Submission Guide

## ✅ **What You Now Have**

A **working RTI submission system** that follows [HMRC's official RTI specifications](https://www.gov.uk/government/collections/real-time-information-online-internet-submissions-support-for-software-developers).

## 🎯 **How to Submit RTI to HMRC**

### **1. Visit Your HMRC Page**
- Go to: `https://payroll-app.test/hmrc`
- You'll see "RTI Configuration Ready" with a green **"Test RTI Submission"** button

### **2. Test RTI Submission**
- Click **"Test RTI Submission"**
- This will:
  - Generate proper RTI XML (FPS format)
  - Add IRMark digital signature
  - Submit to HMRC Government Gateway
  - Return correlation ID for tracking

### **3. Real Payroll Submission**
```php
// In your controller
$rtiService = new \App\Services\RtiSubmissionService();

// Submit FPS for employees
$result = $rtiService->submitFps($employees, $payDate);

// Submit EPS (monthly summary)
$result = $rtiService->submitEps($payrollSummary);
```

## 📋 **Employee Data Format**

```php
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
```

## ⚙️ **Configuration**

Your `.env` file is already set up:
```bash
HMRC_SANDBOX_MODE=false
HMRC_BASE_URL=https://secure.dev.gateway.gov.uk
HMRC_EMPLOYER_REFERENCE=123/AB12345
HMRC_ACCOUNTS_OFFICE_REFERENCE=123PA00012345
HMRC_VENDOR_ID=VENDOR123
```

## 🔄 **Modes**

- **Demo Mode**: `php artisan hmrc:mode sandbox` (simulated)
- **Test Mode**: `php artisan hmrc:mode test` (real HMRC test environment)
- **Live Mode**: `php artisan hmrc:mode live` (production)

## ✨ **That's It!**

No OAuth confusion, no complex setup. Just:
1. **Click the test button** to see it work
2. **Use the service** in your payroll code
3. **Submit real RTI** to HMRC

The system handles all the XML generation, IRMark signatures, and HMRC communication automatically. 