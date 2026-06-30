# RTI (Real Time Information) Setup Guide

## 🎯 **Understanding RTI vs OAuth APIs**

### ❌ **Common Misconception**
Many developers assume HMRC RTI uses OAuth 2.0 APIs like other modern services. **This is incorrect.**

### ✅ **RTI Reality**
RTI (Real Time Information) uses **XML-based submissions** to HMRC's **Government Gateway**, not REST APIs with OAuth.

---

## 📋 **RTI Submission Types**

### 1. **FPS (Full Payment Submission)**
- Employee payment details
- Submitted on or before each pay date
- Contains individual employee payment information

### 2. **EPS (Employer Payment Summary)**
- Employer liability summary
- Monthly submission
- Contains employer-level payment information

### 3. **Earlier Year Update (EYU)**
- Corrections to previous submissions
- Used for historical data updates

---

## 🔧 **Technical Implementation**

### **Authentication Method**
- **IRMark**: XML digital signatures for document integrity
- **Government Gateway Credentials**: Direct portal authentication
- **NO OAuth tokens or scopes required**

### **Submission Protocol**
```
1. Generate XML document (FPS/EPS)
2. Calculate IRMark (SHA-1 hash of canonicalized XML)
3. Submit to Government Gateway Transaction Engine
4. Poll for response/acknowledgment
```

### **Endpoints**
- **Test Environment**: `https://secure.dev.gateway.gov.uk`
- **Live Environment**: `https://secure.gateway.gov.uk`
- **Submission**: `/transaction-engine/submission`
- **Polling**: `/transaction-engine/poll`

---

## 🚫 **Why OAuth Scopes Don't Apply**

### **OAuth Scopes Are For:**
- REST APIs (like Individual Employment API)
- Modern HMRC APIs on `api.service.hmrc.gov.uk`
- Agent Authorisation API
- Making Tax Digital APIs

### **RTI Uses:**
- XML document submission
- Government Gateway portal
- IRMark authentication
- SOAP-style protocol

---

## ⚙️ **Your Application Configuration**

### **Current Setup**
```bash
# Mode: Test (Live RTI XML submissions)
HMRC_SANDBOX_MODE=false
HMRC_BASE_URL=https://secure.dev.gateway.gov.uk

# RTI-specific settings
HMRC_EMPLOYER_REFERENCE=123/AB12345
HMRC_ACCOUNTS_OFFICE_REFERENCE=123PA00012345
```

### **Submission Method**
- **Type**: RTI XML
- **Authentication**: IRMark + Government Gateway
- **Protocol**: XML over HTTPS
- **Format**: GovTalk XML envelope with RTI payload

---

## 🔄 **Switching Modes**

### **Demo Mode (Sandbox)**
```bash
php artisan hmrc:mode sandbox
```
- Simulates RTI submissions
- No real data sent to HMRC
- For development/testing

### **Test Mode (Live RTI)**
```bash
php artisan hmrc:mode test
```
- Real RTI XML submissions
- Uses HMRC test environment
- Requires valid Government Gateway credentials

### **Live Mode (Production)**
```bash
php artisan hmrc:mode live
```
- Production RTI submissions
- Live HMRC environment
- Real payroll data

---

## 📚 **HMRC Documentation**

### **Official RTI Resources**
- [RTI Technical Specifications](https://www.gov.uk/government/collections/real-time-information-online-internet-submissions-support-for-software-developers)
- [Government Gateway Documentation](https://www.gov.uk/government/collections/government-gateway-support-for-software-developers)
- [IRMark Specification](https://www.gov.uk/government/publications/hmrc-irmark-specification)

### **Key Documents**
- RTI RIM (Rules and Interface Management) specifications
- RTI Data Item Guide
- RTI Valid XML Samples
- Local Test Service (LTS) for offline testing

---

## 🛠️ **Development Tools**

### **HMRC Local Test Service (LTS)**
- Offline RTI validation
- IRMark testing
- XML schema validation
- Available from HMRC Developer Hub

### **XML Generation**
- Use RTI XML schemas
- Generate IRMark signatures
- Validate against HMRC samples
- Test with LTS before live submission

---

## ✅ **Next Steps**

1. **Download HMRC LTS** for offline testing
2. **Generate test RTI XML** documents
3. **Implement IRMark calculation** (already done in `HmrcApiService`)
4. **Test XML submission** to Government Gateway
5. **Handle polling responses** for submission status

---

## 🔍 **Troubleshooting**

### **Common Issues**
- **"Invalid scope"**: You're trying to use OAuth on RTI (use XML instead)
- **"Invalid IRMark"**: XML canonicalization or encoding issues
- **"Invalid redirect_uri"**: RTI doesn't use redirects (use direct submission)

### **Solutions**
- Use XML submission methods, not OAuth
- Validate IRMark calculation with HMRC samples
- Test with Local Test Service first
- Follow RTI technical specifications exactly

---

## 📞 **Support**

### **HMRC Developer Support**
- Email: `SDSTeam@hmrc.gov.uk`
- For RTI technical questions
- XML schema issues
- Government Gateway problems

### **Documentation Issues**
- HMRC Developer Hub
- RTI specification updates
- Technical bulletins 