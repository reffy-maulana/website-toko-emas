# Design direction

The application is a practical point of sale and management workspace for an Indonesian gold shop. The interface is clean, airy, and easy to scan during daily counter operations, built around crisp white surfaces, hairline borders, and warm burnt-orange accents.

## Color and surfaces

- **Light mode (default):**
  - Main workspace canvas and cards use crisp white (`#FFFFFF`), paired with a subtle off-white sidebar and inset surface (`#FAFAFA`) and hairline warm-neutral borders (`#E8E6E2`).
  - Primary ink is deep charcoal (`#181715`) with calm neutral secondary text (`#575551` / `#716F6B`).
  - Brand accent is warm burnt orange (`#C95816`) for primary actions, brand mark, active navigation states, and key highlights, paired with a soft orange tint (`#FFF4EB`) for subtle badges and focus indicators.
- **Dark mode:**
  - Uses a balanced deep charcoal-slate palette—neither pitch black nor washed-out flat gray: `#191C22` main canvas, `#14171C` sidebar, `#21252D` cards/tables/modals, `#262B35` table headers and active pills, and `#2E333D` borders.
  - Text is crisp white (`#F7F8FA` / `#FFFFFF`) for primary content and clear light neutral (`#B5BAC6`) for secondary metadata.
  - Brand accent uses warm orange (`#C95816` for white-text primary buttons and `#F28846` for orange text/icon accents on dark surfaces).
- Respect the user's saved light/dark appearance via the theme toggle.
- Reserve strong orange accents for primary actions, selected navigation, and meaningful emphasis. Retain recognizable emerald, amber, and rose semantic colors for statuses (completed, reserved, cancelled, warnings, and errors).
- Maintain accessible WCAG AA contrast for text, controls, and focus indicators in both themes. Never rely on color alone to communicate state.

## Layout and components

- Organize each page into clearly named sections with generous breathing room and restrained elevation (`0 1px 2px` subtle shadow on cards and active sidebar items).
- Use `app-surface` for metric cards, filter panels, and settings containers; use the shared Flux table styling for tabular sections with clean hairline dividers.
- Selected sidebar navigation items appear as clean elevated pills with orange icon and text (`#C95816` in light mode, `#F28846` in dark mode).
- Keep forms, tables, and financial figures readable and left aligned with tabular numerals. Numbered table columns stay narrow. Long tables scroll within their own container on smaller screens.
- In POS, keep the product catalogue, cart, customer details, and payment summary visually distinct. Product cards show real inventory images when available and an honest empty state otherwise. Preserve all prices, stock details, discounts, and transaction controls.
- Use Flux Free components and existing shared controls. Buttons need visible boundaries, `min-h-11` touch height, and clear primary vs. secondary hierarchy.
- On smaller screens, stack sections, allow content to reflow, and keep controls usable by touch and keyboard. Avoid page-wide horizontal overflow.
- Print views prioritize legibility, accurate dimensions, and minimal ink; do not apply interactive workspace styling to printed receipts, labels, or reports.
