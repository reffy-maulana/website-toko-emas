# Design direction

The application is a practical point of sale and management workspace for an Indonesian gold shop. The interface should be calm, warm, and easy to scan during daily work. The POS reference uses a solid workspace background, distinct filled product cards, and a separate order panel; adapt this hierarchy to jewelry rather than copying its content.

## Color and surfaces

- The core palette is cream `#FEF3E2`, gold `#F4AE52`, orange `#D4621A`, and dark brown `#2A1A0E`. Use the existing theme tokens in `resources/css/app.css` for accessible intermediate shades.
- Light mode is the default. Dark mode uses warm brown surfaces with gold accents. Respect the user's saved appearance.
- Use solid, contrasting surface fills to distinguish the workspace, cards, table headers, nested sections, and dialogs. Borders and subtle shadows support separation; they should not be the only visual distinction.
- Reserve strong accent colors for primary actions, selected navigation, and meaningful emphasis. Retain recognizable success, warning, and error colors.
- Use readable contrast for text, controls, and focus indicators in both themes. Do not rely on color alone to communicate state.

## Layout and components

- Organize each page into clearly named sections. Use `app-surface` for independent filter panels and settings content; use the shared Flux table styling for tabular sections.
- Keep forms, tables, and financial information readable and left aligned. Numbered table columns stay narrow. Long tables scroll within their own container on small screens.
- In POS, keep the product catalogue, cart, customer details, and payment summary visually distinct. Product cards show real inventory images when available and an honest empty state otherwise. Preserve all prices, stock details, discounts, and transaction controls.
- Use Flux Free components and existing shared controls. Buttons need visible boundaries and padding; maintain clear primary and secondary action hierarchy.
- On smaller screens, stack sections, allow content to reflow, and keep controls usable by touch and keyboard. Avoid page-wide horizontal overflow.
- Print views prioritize legibility, accurate dimensions, and minimal ink; do not apply the interactive workspace styling to printed receipts, labels, or reports.
