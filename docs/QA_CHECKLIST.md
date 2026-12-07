# Release QA checklist

Complete this checklist against a production-like copy before a store begins using a release. Record the app version, test account roles, device/browser, and any failure that needs follow-up.

## Authorization and data exposure

- [ ] Confirm owner, admin, and cashier access for dashboard, inventory, POS, reports, user management, cancellation, print settings, and purchase-cost fields.
- [ ] Try direct URLs and altered request values with each role; rejected actions must not change records.
- [ ] Confirm purchase costs and gross profit are absent from admin/cashier pages, CSV files, labels, and receipts.
- [ ] Confirm QR labels contain no selling price or purchase cost.

## Responsive and accessibility checks

- [ ] Check dashboard, inventory, sales, reports, and POS at 320 px, 375 px, 768 px, and desktop widths; no page-level horizontal scrolling or clipped actions.
- [ ] Complete search, filters, forms, dialogs, POS checkout, and pagination with keyboard only.
- [ ] Confirm visible focus, useful field labels, readable error messages, and focus return after closing dialogs.
- [ ] Check chart data can be understood without relying on color alone and is available in the accompanying data table.
- [ ] Check text zoom at 200% and verify that tables remain usable on narrow screens.

## Operational and performance checks

- [ ] Exercise a normal checkout, a rejected underpayment, cancellation, photo upload, report export, and receipt/label printing with non-production data.
- [ ] With a representative test dataset, inspect dashboard and report query counts and timings; check for repeated per-row queries and unbounded result lists.
- [ ] On HTTPS, test browser QR camera permissions, USB scanner input, and at least one real receipt printer and label printer.

## Deployment and recovery

- [ ] Verify `APP_DEBUG=false`, HTTPS, the `public/` document root, writable storage/cache directories, and successful login after deployment.
- [ ] Take a database and uploaded-file backup, restore both into an isolated copy, and verify inventory photos, a receipt, and report totals.
- [ ] Record restore duration and confirm the application can return to service from the restored copy.

Do not mark a manual check complete from automated test results alone.
