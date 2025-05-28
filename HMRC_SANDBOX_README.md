# HMRC Sandbox Implementation

## Overview

This Laravel payroll application includes a comprehensive HMRC (HM Revenue & Customs) sandbox implementation that simulates real HMRC API interactions for testing and development purposes. The sandbox provides realistic responses without making actual submissions to HMRC.

## 🧪 Sandbox Features

### Core Functionality
- **FPS (Full Payment Submission)** - Submit employee payroll data
- **EPS (Employer Payment Summary)** - Submit employer payment summaries
- **Status Checking** - Check submission status with HMRC
- **Retry Mechanism** - Retry failed submissions
- **Connection Testing** - Test HMRC API connectivity

### Realistic Simulation
- **Random Response Scenarios** - Success, pending, validation errors, business errors
- **Processing Delays** - Simulated API response times (1-3 seconds)
- **Correlation IDs** - Unique tracking identifiers for each submission
- **Status Progression** - Submissions can progress from pending → processing → accepted
- **Error Handling** - Realistic error codes and messages

## 🚀 Getting Started

### Prerequisites
- Laravel 11.x
- Vue.js 3 with Inertia.js
- SQLite/MySQL database
- Node.js and npm

### Installation

1. **Database Setup**
   ```bash
   php artisan migrate
   php artisan db:seed --class=HmrcSubmissionSeeder
   ```

2. **Build Assets**
   ```bash
   npm install
   npm run build
   ```

3. **Environment Configuration**
   Add to your `.env` file:
   ```env
   HMRC_CLIENT_ID=sandbox-client-id
   HMRC_CLIENT_SECRET=sandbox-client-secret
   HMRC_REDIRECT_URI=https://payroll-app.test/api/hmrc/callback
   HMRC_SANDBOX_MODE=true
   HMRC_BASE_URL=https://test-api.service.hmrc.gov.uk
   HMRC_EMPLOYER_REFERENCE=123/AB12345
   HMRC_ACCOUNTS_OFFICE_REFERENCE=123PA00012345
   ```

## 📋 API Endpoints

### Authentication
- `GET /api/hmrc/auth-url` - Get HMRC authorization URL
- `POST /api/hmrc/callback` - Handle OAuth callback

### Submissions
- `POST /api/hmrc/submit-fps` - Submit FPS (Full Payment Submission)
- `POST /api/hmrc/submit-eps` - Submit EPS (Employer Payment Summary)
- `GET /api/hmrc/submissions` - List all submissions with filtering
- `GET /api/hmrc/submissions/{id}/status` - Check submission status
- `POST /api/hmrc/submissions/{id}/retry` - Retry failed submission

### Testing
- `GET /api/hmrc/test-connection` - Test HMRC connection

## 🎯 Usage Examples

### Submit FPS
```javascript
const response = await fetch('/api/hmrc/submit-fps', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken
    },
    body: JSON.stringify({
        pay_period: '2024-11',
        employee_ids: [1, 2, 3] // Optional: specific employees
    })
});
```

### Submit EPS
```javascript
const response = await fetch('/api/hmrc/submit-eps', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken
    },
    body: JSON.stringify({
        pay_period: '2024-11',
        no_payment_for_period: false
    })
});
```

### Check Status
```javascript
const response = await fetch(`/api/hmrc/submissions/${submissionId}/status`);
```

## 🔧 Sandbox Service

### HmrcSandboxService Class

The `HmrcSandboxService` class provides all sandbox functionality:

```php
// Submit FPS
$response = $sandboxService->submitFps($payrollData);

// Submit EPS
$response = $sandboxService->submitEps($summaryData);

// Check status
$status = $sandboxService->checkSubmissionStatus($correlationId);

// Test connection
$result = $sandboxService->testConnection();
```

### Response Scenarios

The sandbox randomly generates different scenarios:

- **Success (60%)** - Submission accepted immediately
- **Pending (20%)** - Submission received, processing
- **Validation Error (10%)** - Invalid data format
- **Business Error (5%)** - Business rule violations
- **System Error (5%)** - HMRC system issues

### Sample Response Structure

```json
{
    "status": "accepted",
    "correlation_id": "FPS-20241115-ABC123XY",
    "message": "FPS submission accepted by HMRC",
    "submission_id": "HMRC-FPS-SANDBOX001",
    "timestamp": "2024-11-15T10:30:00Z"
}
```

## 🎨 Frontend Interface

### Vue.js Components

The HMRC interface is built with Vue.js and includes:

- **Submission Dashboard** - Overview of all submissions
- **Statistics Cards** - Total, pending, successful, failed submissions
- **Filtering** - By type, status, tax year
- **Real-time Status Updates** - Check and update submission status
- **Retry Functionality** - Retry failed submissions
- **Sandbox Indicators** - Clear indication of sandbox mode

### Key Features

- **Responsive Design** - Works on desktop and mobile
- **Real-time Feedback** - Loading states and progress indicators
- **Error Handling** - User-friendly error messages
- **Sandbox Warnings** - Clear indication this is a test environment

## 📊 Database Schema

### HMRC Submissions Table

```sql
CREATE TABLE hmrc_submissions (
    id BIGINT PRIMARY KEY,
    submission_type VARCHAR(255), -- 'FPS', 'EPS'
    tax_year VARCHAR(255),        -- '2024-25'
    pay_period VARCHAR(255),      -- '2024-11'
    employee_ids JSON,            -- Array of employee IDs
    submission_data JSON,         -- Full submission payload
    response_data JSON,           -- HMRC response data
    correlation_id VARCHAR(255),  -- HMRC correlation ID
    status VARCHAR(255),          -- 'pending', 'submitted', 'accepted', 'failed'
    hmrc_response TEXT,           -- Legacy response field
    error_code VARCHAR(255),      -- Error code if failed
    error_message TEXT,           -- Error message if failed
    submitted_at TIMESTAMP,       -- When submitted
    acknowledged_at TIMESTAMP,    -- When acknowledged by HMRC
    retry_count INTEGER,          -- Number of retry attempts
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

## 🧪 Testing Scenarios

### Successful Submission
1. Navigate to HMRC Submissions page
2. Click "New Submission"
3. Select FPS or EPS
4. Choose pay period
5. Submit - should show success with correlation ID

### Failed Submission (Simulated)
- The sandbox randomly generates failures
- Failed submissions can be retried (max 3 attempts)
- Different error types: validation, business rules, system errors

### Status Checking
1. Find a pending submission
2. Click "Check Status"
3. Status may progress: submitted → processing → accepted

### Connection Testing
1. Click "Test Connection" button
2. Should show sandbox connection details
3. Includes API version and rate limit info

## 🔒 Security Considerations

### Sandbox Safety
- **No Real API Calls** - All responses are simulated
- **No Sensitive Data** - Uses test data only
- **Clear Indicators** - Sandbox mode clearly marked
- **Environment Isolation** - Separate from production

### Data Protection
- All test data is clearly marked as sandbox
- No real employee or financial data used
- Correlation IDs are clearly prefixed with test identifiers

## 🚀 Production Considerations

### Switching to Production
To switch from sandbox to production HMRC API:

1. **Update Environment Variables**
   ```env
   HMRC_SANDBOX_MODE=false
   HMRC_BASE_URL=https://api.service.hmrc.gov.uk
   HMRC_CLIENT_ID=your-production-client-id
   HMRC_CLIENT_SECRET=your-production-client-secret
   ```

2. **Implement Real HMRC Service**
   - Replace `HmrcSandboxService` with `HmrcProductionService`
   - Implement OAuth 2.0 flow
   - Handle real API responses
   - Implement proper error handling

3. **Security Updates**
   - Secure credential storage
   - API rate limiting
   - Audit logging
   - Data encryption

## 📝 Logging

### Sandbox Logging
All sandbox activities are logged with `SANDBOX:` prefix:

```php
Log::info('SANDBOX: Submitting FPS', ['data' => $payrollData]);
Log::info('SANDBOX: Checking submission status', ['correlation_id' => $correlationId]);
```

### Log Locations
- Laravel logs: `storage/logs/laravel.log`
- Browser console: Network requests and responses
- Database: All submissions stored in `hmrc_submissions` table

## 🛠️ Troubleshooting

### Common Issues

1. **Seeder Fails**
   - Ensure migrations are run first
   - Check database connection
   - Verify model casting is correct

2. **Frontend Not Loading**
   - Run `npm run build`
   - Check browser console for errors
   - Verify Inertia.js setup

3. **API Errors**
   - Check CSRF token
   - Verify route definitions
   - Check controller method names

4. **SQLite Date Function Error**
   - Error: `no such function: DATE_FORMAT`
   - **Solution**: The application automatically detects SQLite and uses `strftime()` instead of `DATE_FORMAT()`
   - This is handled automatically in the `HmrcController` for payroll data queries
   - No manual intervention required

### Debug Mode
Enable debug mode in `.env`:
```env
APP_DEBUG=true
LOG_LEVEL=debug
```

### Database Compatibility
The application supports both MySQL and SQLite:
- **MySQL**: Uses `DATE_FORMAT()` for date queries
- **SQLite**: Uses `strftime()` for date queries
- Detection is automatic based on `config('database.default')`

## 📚 Additional Resources

### HMRC Documentation
- [HMRC Developer Hub](https://developer.service.hmrc.gov.uk/)
- [PAYE API Documentation](https://developer.service.hmrc.gov.uk/api-documentation/docs/api/service/payroll-api/)
- [OAuth 2.0 Guide](https://developer.service.hmrc.gov.uk/api-documentation/docs/authorisation/)

### Laravel Resources
- [Laravel Documentation](https://laravel.com/docs)
- [Inertia.js Documentation](https://inertiajs.com/)
- [Vue.js Documentation](https://vuejs.org/)

## 🤝 Contributing

When contributing to the HMRC sandbox:

1. Maintain sandbox safety - no real API calls
2. Add comprehensive logging
3. Include realistic error scenarios
4. Update documentation
5. Test all scenarios thoroughly

## 📄 License

This sandbox implementation is part of the Laravel Payroll Application and follows the same license terms.

---

**⚠️ Important Notice**: This is a sandbox/testing environment. No real submissions are made to HMRC. All responses are simulated for development and testing purposes only. 