# TODO

## WPS Report Update
- [ ] Update `PayrollController@wpsReport` to support `company_id` filter and return fields: Employee Name, WPS Number, WPS First Salary.
- [ ] Update `resources/views/payroll/wps.blade.php` UI to show only required columns and add company-wise filter dropdown.
- [x] Update `WPSExportController` + export formatting to include WPS First Salary (since user selected option 2).

- [ ] Manually test:
  - [ ] `/payroll/wps?month=YYYY-MM` (no company filter)
  - [ ] `/payroll/wps?month=YYYY-MM&company_id=1`
  - [ ] Download WPS with/without company filter (should not break)

