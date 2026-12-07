# Printing Guide

The application uses authenticated browser print views for receipts and jewelry labels. Printing uses the browser's native print dialog and the stored Module 4 settings.

## Approach

- Use dedicated authenticated Blade views for print output, separate from Livewire's interactive markup. The POS opens a scanner for camera input; scanner errors leave manual SKU or token entry available.
- Use CSS `@media print` and `window.print()` with native browser printing.
- Use millimeters for paper and label dimensions. Do not require a proprietary printer SDK or a local background print server.
- Keep navigation and interactive controls out of print output.

## Receipts

The receipt route supports 58 mm thermal paper, 80 mm thermal paper, and A4; the owner selects a default size in Store Settings. It prints store name and logo, contact details, invoice number, date/time, cashier, optional customer, item snapshots, purity, weight, selling price, applicable making fee, discounts, total, payment details, change, payment status, and configurable footer.

Receipt values come from historical sale snapshots. Never include purchase cost or profit. Mark cancelled transaction receipts clearly and support reprinting.

## Jewelry labels

Print individual labels from an inventory detail or select up to 100 inventory items for a batch. Labels show store name, QR code, SKU, product name, purity, and weight. QR content is the item's opaque UUID token; prices, purchase costs, and customer data are excluded. The POS scanner resolves the scanned identifier through the existing server-side item lookup. Do not show mutable selling prices. Use a high-contrast QR code with a quiet zone.

Support thermal jewelry label printers and A4 label sheets. Store width, height, margins, and font size with the owner-only print settings. The calibration view prints a 100 mm ruler and a sample label; A4 sheets use the configured dimensions and margins. The label layout is previewed in the browser before the user starts printing.

The invoice prefix, currency, and timezone are fixed to the business rules (`INV`, IDR, `Asia/Jakarta`); the settings screen displays them as read-only. Camera scanning requires browser camera permission and HTTPS outside localhost.

## Calibration checklist

1. Select the printer's actual stock size and disable browser scaling where possible.
2. Print a calibration test and measure the result against the configured dimensions.
3. Confirm labels do not clip the QR quiet zone, SKU, purity, or weight.
4. Verify receipts on each supported paper width and mark cancelled receipt output.
5. Re-test after changing printer drivers, browser versions, or paper stock.
