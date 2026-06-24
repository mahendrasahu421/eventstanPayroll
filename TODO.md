# TODO - Carry Forward Salary (WPS Overpayment Recovery)

- [ ] Implement updated carry-forward logic in `app/Services/PayrollService.php`:
  - [ ] Generate carry-forward = max(0, fixed WPS First Salary - actual net salary) (per rule #1).
  - [ ] During next payroll, recover pending carry-forward only up to available amount (partial recovery) (rules #2, #4).
  - [ ] Ensure recovery reduces final payable salary and updates WPS second transfer accordingly (rule #3).
  - [ ] Update `extra_salary_carry_forwards` rows with partial recovery and remaining balance; maintain idempotency and audit fields (rule #6).
  - [ ] Fix idempotency for partial recovery to avoid double-applying on re-runs.


- [ ] Fix payroll preview/processing visibility:
  - [ ] Ensure preview shows carry-forward balance before processing and does not duplicate elsewhere.

- [ ] UI changes in `resources/views/payroll/bulk.blade.php`:
  - [ ] Move **Carry Forward Salary** column immediately next to **Advance Payments** (rule #5).

- [ ] Verification:
  - [ ] Manual test scenario: Net 485.83 vs WPS First 800 -> carry-forward 314.17.
  - [ ] Next month: verify deduction reduces net/payable salary and remaining carry-forward is correct when insufficient.

