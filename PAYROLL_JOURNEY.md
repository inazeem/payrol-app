# Payroll Journey: End-to-End (Employee to HMRC Acceptance)

This guide explains the full operational flow in this project, in the exact order most payroll teams follow each month.

## 1. Prerequisites

Before running payroll, confirm:

1. Application is running (`php artisan serve`) and frontend is available.
2. Database is migrated and seeded (`php artisan migrate`, `php artisan db:seed`).
3. HMRC configuration is set in `.env`.
4. HMRC mode is correct:
   1. Sandbox/demo for testing UI behavior.
   2. Test/live for real HMRC RTI XML submission.

## 2. Add Employees First

Payroll cannot be processed without employee records.

What to create for each employee:

1. Identity and contact details.
2. Employment details (start date, employee number).
3. Tax settings (tax code, NI number, pension flags if applicable).
4. Salary/pay basis used by payroll calculations.

UI path:

1. Go to Employees.
2. Create employee records.
3. Verify each record has valid NI number and tax code.

Why this matters:

1. FPS XML requires employee-level items.
2. Missing or invalid data causes payroll or RTI validation issues.

## 3. Build Payroll for the Period

After employees exist, create payroll records for the pay period (for example `2026-06`).

Typical flow:

1. Open Payroll/Payrolls page.
2. Select period and pay date.
3. Calculate payroll (single or bulk).
4. Review values:
   1. Gross pay.
   2. Income tax.
   3. NI contributions.
   4. Net pay.
5. Save/confirm records.

Expected outcome:

1. Payroll records exist for the period.
2. These records are later used to assemble FPS submission data.

## 4. Review Payroll Outputs

Before HMRC submission:

1. Check payroll summary totals.
2. Download/verify payslips where needed.
3. Confirm no employee is missing from the period.
4. Confirm tax year and pay period values are correct.

## 5. Submit to HMRC (RTI)

Go to HMRC page and submit in this order:

1. FPS (Full Payment Submission):
   1. Sends employee payment details.
   2. Usually required each pay run.
2. EPS (Employer Payment Summary):
   1. Sends employer-level adjustments/no-payment info.
   2. Usually monthly or when required.

API endpoints used by UI:

1. `POST /api/hmrc/submit-fps`
2. `POST /api/hmrc/submit-eps`

## 6. Understand Status Lifecycle

A submission status can move through:

1. `pending`: created but not finalized.
2. `submitted`: HMRC gateway acknowledged receipt (you usually get correlation ID).
3. `accepted`: HMRC processed successfully.
4. `failed`: HMRC rejected (validation/auth/service issues).

Important:

1. `submitted` is not final acceptance.
2. You must poll/check status to get the final HMRC decision.

## 7. Poll/Check HMRC Status

After submit, click status check in HMRC page for each submission.

API endpoint:

1. `GET /api/hmrc/submissions/{id}/status`

What happens:

1. App polls HMRC using correlation ID.
2. Stores updated status and response details.
3. Shows accepted/failed with HMRC message.

Typical timing:

1. Often seconds to a few minutes.
2. Poll every 30 to 60 seconds if still in `submitted`.

## 8. If Failed, Diagnose and Retry

Common failure categories:

1. Authentication failures (Sender ID/password or service access).
2. XML/schema issues (data format or required fields).
3. Environment mismatch (wrong endpoint/mode).

Retry flow:

1. Fix root cause.
2. Use retry on the specific submission.
3. Poll status again.

API endpoint:

1. `POST /api/hmrc/submissions/{id}/retry`

## 9. Download Final XML (Audit/Support)

For each HMRC submission, you can download final generated XML from the submission View modal.

Also available by API:

1. `GET /api/hmrc/submissions/{id}/download-xml`

Notes:

1. Downloaded XML includes final GovTalk structure with IRmark.
2. Sender password is masked in downloadable XML for safety.

## 10. Month-End Operational Checklist

Run this checklist every period:

1. Employees updated (new joiners/leavers/tax code changes).
2. Payroll calculated and reviewed.
3. Payslips generated/validated.
4. FPS submitted.
5. EPS submitted if needed.
6. Status polled until final (`accepted` or actionable `failed`).
7. Any failed submissions retried after fix.
8. Final XML and response archived.

## 11. Practical Sequence Example (One Monthly Cycle)

1. Add/update employees.
2. Create June payroll records.
3. Validate totals and payslips.
4. Submit FPS for June.
5. Submit EPS for June (if applicable).
6. Poll status for both.
7. If rejected, fix issue and retry.
8. Download/store final XML evidence.

## 12. Where to Operate in UI

1. Employees page: create and maintain employee data.
2. Payrolls page: calculate and review payroll records.
3. HMRC page: submit FPS/EPS, check status, retry, view/download XML.

## 13. Recommended Team Roles

1. Payroll admin:
   1. Employee maintenance.
   2. Payroll calculation checks.
2. Compliance/admin:
   1. HMRC submissions.
   2. Status polling and closure.
3. Technical support:
   1. Investigate failed HMRC responses.
   2. Validate configuration and environment.

## 14. Troubleshooting Shortlist

If a submission is stuck or failing:

1. Confirm `.env` values are loaded (`php artisan config:clear`).
2. Validate HMRC credentials and service access.
3. Check submission details modal for `error_message`.
4. Download XML and inspect payload.
5. Retry only after fixing cause.

---

This is the canonical operating journey for this project: Employee -> Payroll -> FPS/EPS -> Status Polling -> Acceptance/Retry -> XML Archive.
