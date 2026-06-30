# UK Payroll System with HMRC Integration

A comprehensive Laravel-based payroll system designed for UK businesses, featuring automatic tax calculations, National Insurance contributions, pension auto-enrollment, and Real-Time Information (RTI) submissions to HMRC.

## Features

### Core Payroll Features
- **Employee Management**: Complete CRUD operations for employee records
- **Payroll Calculations**: Automatic calculation of:
  - Income Tax (PAYE) based on UK tax codes
  - National Insurance contributions (Employee and Employer)
  - Pension contributions with auto-enrollment
  - Student loan deductions
  - Custom deductions (pre-tax and post-tax)
- **Payslip Generation**: Professional PDF payslips
- **Year-to-Date Tracking**: Automatic YTD calculations for tax and NI

### HMRC Integration
- **Real-Time Information (RTI)**: Submit FPS and EPS to HMRC
- **OAuth Authentication**: Secure HMRC API integration
- **Submission Tracking**: Monitor submission status and responses
- **Error Handling**: Comprehensive error logging and retry mechanisms

### Advanced Features
- **Bulk Processing**: Calculate payroll for multiple employees
- **Tax Code Management**: Support for all UK tax codes (2024-25)
- **Audit Trail**: Complete calculation details for compliance
- **API-First Design**: RESTful API for integration with other systems

## Installation

### Prerequisites
- PHP 8.1 or higher
- Composer
- SQLite/MySQL/PostgreSQL
- Laravel 11.x

### Setup Instructions

1. **Clone and Install Dependencies**
   ```bash
   cd payroll-app
   composer install
   ```

2. **Environment Configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Database Setup**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

4. **HMRC Configuration** (Optional)
   Add your HMRC API credentials to `.env`:
   ```env
   HMRC_SANDBOX=true
   HMRC_CLIENT_ID=your_client_id
   HMRC_CLIENT_SECRET=your_client_secret
   HMRC_EMPLOYER_REFERENCE=your_employer_reference
   ```

## Usage

### Operational Guide

- End-to-end monthly process: [PAYROLL_JOURNEY.md](PAYROLL_JOURNEY.md)

### Quick Start - Test Payroll Calculation

Visit the test endpoint to see the system in action:
```
GET /api/test-payroll
```

This will calculate payroll for the first employee in the database using current UK tax rates.

### API Endpoints

#### Employee Management
```
GET    /api/employees           # List all employees
POST   /api/employees           # Create new employee
GET    /api/employees/{id}      # Get employee details
PUT    /api/employees/{id}      # Update employee
DELETE /api/employees/{id}      # Delete employee
```

#### Payroll Operations
```
GET    /api/payrolls                    # List payroll records
POST   /api/payrolls                   # Create payroll record
GET    /api/payrolls/{id}              # Get payroll details
POST   /api/payrolls/calculate         # Calculate payroll (preview)
POST   /api/payrolls/bulk-calculate    # Bulk calculate for all employees
GET    /api/payrolls/summary/{period}  # Get payroll summary
GET    /api/payrolls/{id}/payslip      # Download PDF payslip
```

#### HMRC Integration
```
GET    /api/hmrc/auth-url              # Get HMRC OAuth URL
POST   /api/hmrc/callback             # Handle OAuth callback
POST   /api/hmrc/submit-fps           # Submit Full Payment Submission
POST   /api/hmrc/submit-eps           # Submit Employer Payment Summary
GET    /api/hmrc/submissions          # List submissions
GET    /api/hmrc/submissions/{id}/status # Check submission status
```

### Example API Calls

#### Calculate Payroll for Employee
```bash
curl -X POST http://localhost:8000/api/payrolls/calculate \
  -H "Content-Type: application/json" \
  -d '{
    "employee_id": 1,
    "pay_period": "2024-12",
    "pay_date": "2024-12-31"
  }'
```

#### Bulk Calculate Payroll
```bash
curl -X POST http://localhost:8000/api/payrolls/bulk-calculate \
  -H "Content-Type: application/json" \
  -d '{
    "pay_period": "2024-12",
    "pay_date": "2024-12-31"
  }'
```

#### Get Payroll Summary
```bash
curl http://localhost:8000/api/payrolls/summary/2024-12
```

## Database Schema

### Key Tables
- **employees**: Employee personal and employment details
- **payrolls**: Payroll calculations and results
- **tax_codes**: UK tax codes and rates
- **deductions**: Employee-specific deductions
- **hmrc_submissions**: RTI submission tracking

### Sample Employee Data
The system includes sample employees with realistic UK data:
- John Smith (£35,000 salary)
- Sarah Johnson (£42,000 salary)
- David Williams (£65,000 salary)
- Lisa Brown (£28,000 part-time)

## Tax Calculations

### 2024-25 Tax Rates
- **Personal Allowance**: £12,570
- **Basic Rate**: 20% (up to £37,700)
- **Higher Rate**: 40% (£37,701 - £125,140)
- **Additional Rate**: 45% (over £125,140)

### National Insurance (2024-25)
- **Primary Threshold**: £12,570
- **Upper Earnings Limit**: £50,270
- **Employee Rate**: 12% (2% above UEL)
- **Employer Rate**: 13.8%

### Pension Auto-Enrollment
- **Minimum Employee**: 5%
- **Minimum Employer**: 3%
- **Qualifying Earnings**: £6,240 - £50,270

## HMRC Integration

### Getting Started with HMRC API

1. **Register with HMRC Developer Hub**
   - Visit: https://developer.service.hmrc.gov.uk/
   - Create application for RTI API access

2. **OAuth Flow**
   ```bash
   # Get authorization URL
   GET /api/hmrc/auth-url
   
   # User authorizes and returns with code
   # Handle callback
   POST /api/hmrc/callback
   ```

3. **Submit RTI Data**
   ```bash
   # Submit Full Payment Submission
   POST /api/hmrc/submit-fps
   {
     "payroll_ids": [1, 2, 3],
     "tax_year": "2024-25"
   }
   ```

### Submission Types
- **FPS (Full Payment Submission)**: Submit payroll data for employees
- **EPS (Employer Payment Summary)**: Submit employer-level data
- **EYU (Earlier Year Update)**: Corrections to previous submissions

## Security & Compliance

### Data Protection
- Employee data encrypted at rest
- Secure API authentication
- Audit logging for all operations
- GDPR compliance features

### HMRC Compliance
- Real-time submission capability
- Accurate tax calculations
- Proper error handling
- Submission acknowledgment tracking

## Development

### Running the Application
```bash
php artisan serve
```

### Running Tests
```bash
php artisan test
```

### Code Structure
```
app/
├── Models/           # Eloquent models
├── Services/         # Business logic
├── Http/Controllers/ # API controllers
└── ...

database/
├── migrations/       # Database schema
└── seeders/         # Sample data

resources/
└── views/           # Payslip templates
```

## Troubleshooting

### Common Issues

1. **Tax Code Not Found**
   - Ensure tax codes are seeded: `php artisan db:seed TaxCodeSeeder`

2. **HMRC API Errors**
   - Check credentials in `.env`
   - Verify sandbox/production settings
   - Check HMRC Developer Hub for API status

3. **PDF Generation Issues**
   - Ensure dompdf is installed: `composer require barryvdh/laravel-dompdf`
   - Check file permissions for storage

### Support
For issues and questions:
- Check Laravel documentation: https://laravel.com/docs
- HMRC Developer Hub: https://developer.service.hmrc.gov.uk/
- UK Government payroll guidance: https://www.gov.uk/running-payroll

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Disclaimer

This software is provided for educational and development purposes. Always consult with qualified accountants and ensure compliance with current UK tax legislation before using in production environments.
