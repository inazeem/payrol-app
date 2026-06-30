# 🔄 HMRC Live API Setup Guide

This guide will help you switch from the local sandbox simulation to the real HMRC test environment, and eventually to production.

## 📋 Prerequisites

1. **HMRC Developer Account**: Register at [HMRC Developer Hub](https://developer.service.hmrc.gov.uk/)
2. **Test Application**: Create a test application in the HMRC Developer Hub
3. **Production Application**: Create a production application (for live use)
4. **Valid Employer Details**: PAYE reference, Accounts Office reference, etc.

## 🔧 Step 1: HMRC Developer Hub Setup

### 1.1 Register and Create Application

1. Go to [HMRC Developer Hub](https://developer.service.hmrc.gov.uk/)
2. Register for a developer account
3. Create a new application:
   - **Application Name**: Your Payroll Application
   - **Environment**: Start with "Sandbox" for testing
   - **APIs**: Select "PAYE for Employers"

### 1.2 Get Credentials

After creating your application, you'll receive:
- **Client ID**: Your application identifier
- **Client Secret**: Your application secret key
- **Redirect URI**: Must match your application URL

## 🔧 Step 2: Environment Configuration

### 2.1 Update .env File

```bash
# HMRC Configuration for Test Environment
HMRC_CLIENT_ID=your-hmrc-test-client-id
HMRC_CLIENT_SECRET=your-hmrc-test-client-secret
HMRC_REDIRECT_URI=https://your-domain.com/api/hmrc/callback
HMRC_SANDBOX_MODE=false
HMRC_GATEWAY_TEST=1
HMRC_BASE_URL=https://test-transaction-engine.tax.service.gov.uk
HMRC_SUBMISSION_URL=https://test-transaction-engine.tax.service.gov.uk/submission
HMRC_POLL_URL=https://test-transaction-engine.tax.service.gov.uk/poll
HMRC_SENDER_ID=your-hmrc-sender-id
HMRC_SENDER_PASSWORD=your-hmrc-sender-password
HMRC_EMPLOYER_REFERENCE=123/AB12345
HMRC_ACCOUNTS_OFFICE_REFERENCE=123PA00012345
```

### 2.2 Production Configuration

For production, update:
```bash
HMRC_BASE_URL=https://api.service.hmrc.gov.uk
HMRC_SANDBOX_MODE=false
```

## 🔧 Step 3: XML Transaction Engine Flow (GovTalk)

### 3.1 Submission Conversation

1. Build a valid GovTalk XML message body (FPS/EPS) against HMRC schemas
2. Generate `IRmark` from the canonicalized XML body
3. Submit XML to Transaction Engine `/submission`
4. Store `CorrelationID` from response
5. Poll Transaction Engine `/poll` using the same `CorrelationID`
6. Persist acceptance/rejection and GovTalk errors

### 3.2 Sender Credentials (clear authentication)

For XML Transaction Engine submissions, configure sender credentials:
- `HMRC_SENDER_ID`
- `HMRC_SENDER_PASSWORD`

These are sent in GovTalk `SenderDetails/IDAuthentication`.

## 🔧 Step 4: Testing the Integration

### 4.1 Connection Test

1. Ensure `HMRC_SANDBOX_MODE=false` in your `.env`
2. Visit the HMRC section in your application
3. Submit an FPS/EPS XML payload
4. Click "Test Connection" to verify API connectivity

### 4.2 Test Submissions

1. **FPS Test**: Submit a Full Payment Submission with test data
2. **EPS Test**: Submit an Employer Payment Summary
3. **Status Check**: Verify submission status updates
4. **Error Handling**: Test with invalid data to see error responses

## 📊 Step 5: Monitoring and Logging

### 5.1 HMRC Developer Hub

- Monitor API usage in the HMRC Developer Hub
- Check rate limits and quotas
- View API call logs and responses

### 5.2 Application Logs

Check Laravel logs for HMRC API interactions:
```bash
tail -f storage/logs/laravel.log | grep HMRC
```

## 🔧 Step 6: Production Deployment

### 6.1 Production Application

1. Create a production application in HMRC Developer Hub
2. Complete the production application approval process
3. Update environment variables with production credentials

### 6.2 Production Checklist

- [ ] Production HMRC application approved
- [ ] SSL certificate installed
- [ ] Environment variables updated
- [ ] Error handling tested
- [ ] Monitoring setup
- [ ] Backup procedures in place

## 🚨 Important Considerations

### 6.1 Rate Limits

HMRC APIs have rate limits:
- **Test Environment**: 1000 requests per hour
- **Production**: Higher limits based on your application

### 6.2 Data Requirements

Ensure your payroll data includes:
- Valid National Insurance numbers
- Correct tax codes
- Accurate pay dates
- Proper PAYE calculations

### 6.3 Error Handling

Common HMRC API errors:
- **401 Unauthorized**: Token expired or invalid
- **403 Forbidden**: Insufficient permissions
- **422 Unprocessable Entity**: Invalid data format
- **429 Too Many Requests**: Rate limit exceeded

## 🔧 Step 7: Switching Between Modes

### 7.1 Sandbox Mode (Local Simulation)
```bash
HMRC_SANDBOX_MODE=true
```

### 7.2 Test API Mode (Real HMRC Test)
```bash
HMRC_SANDBOX_MODE=false
HMRC_GATEWAY_TEST=1
HMRC_BASE_URL=https://test-transaction-engine.tax.service.gov.uk
HMRC_SUBMISSION_URL=https://test-transaction-engine.tax.service.gov.uk/submission
HMRC_POLL_URL=https://test-transaction-engine.tax.service.gov.uk/poll
```

### 7.3 Production Mode (Live HMRC)
```bash
HMRC_SANDBOX_MODE=false
HMRC_GATEWAY_TEST=0
HMRC_BASE_URL=https://transaction-engine.tax.service.gov.uk
HMRC_SUBMISSION_URL=https://transaction-engine.tax.service.gov.uk/submission
HMRC_POLL_URL=https://transaction-engine.tax.service.gov.uk/poll
```

## 🔧 Step 8: Troubleshooting

### 8.1 Authorization Issues

**Problem**: "Authorization required" message
**Solution**: 
1. Check client ID and secret
2. Verify redirect URI matches HMRC application settings
3. Complete OAuth flow again

### 8.2 API Errors

**Problem**: API calls failing
**Solution**:
1. Check access token validity
2. Verify API endpoints
3. Review request payload format
4. Check HMRC service status

### 8.3 Token Refresh

**Problem**: Access token expired
**Solution**: The application automatically refreshes tokens using the refresh token

## 📞 Support

### HMRC Support
- **Developer Hub**: [https://developer.service.hmrc.gov.uk/](https://developer.service.hmrc.gov.uk/)
- **API Documentation**: [https://developer.service.hmrc.gov.uk/api-documentation](https://developer.service.hmrc.gov.uk/api-documentation)
- **Support**: Use the HMRC Developer Hub support channels

### Application Support
- Check Laravel logs: `storage/logs/laravel.log`
- Enable debug mode: `APP_DEBUG=true` (development only)
- Review API responses in browser developer tools

## 🔄 Migration Timeline

### Phase 1: Local Testing (Current)
- ✅ Local sandbox simulation working
- ✅ UI and workflows tested

### Phase 2: HMRC Test Environment
- 🔄 Switch to real HMRC test API
- 🔄 Complete OAuth authorization
- 🔄 Test all submission types
- 🔄 Verify error handling

### Phase 3: Production Deployment
- ⏳ Production application approval
- ⏳ Live environment setup
- ⏳ Production testing
- ⏳ Go-live

## 📝 Next Steps

1. **Update Environment**: Set `HMRC_SANDBOX_MODE=false`
2. **Add Credentials**: Update `.env` with your HMRC application credentials
3. **Test Authorization**: Complete OAuth flow in the application
4. **Submit Test Data**: Try FPS and EPS submissions
5. **Monitor Results**: Check HMRC Developer Hub for API calls
6. **Plan Production**: Prepare for production application approval

---

**Note**: Always test thoroughly in the HMRC test environment before deploying to production. The test environment uses the same API structure as production but with simulated HMRC backend processing. 