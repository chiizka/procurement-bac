# Color for purchase request row actions

Baseline commit `538eae776d61a6e463149536aab9b5669f95e0e6` with the working-tree icon buttons. The user selected the desktop row actions in the Purchase Requests table and asked for more color after reviewing the icon-button treatment.

## Design language

- **Audited surface** — The desktop Purchase Requests table at `/purchase-requests`. Its staff row actions are Documents, Edit, and View logs.
- **Design sources** — `resources/views/layouts/app.blade.php` loads `resources/css/app.css` through Vite. `tailwind.config.js` uses the default Tailwind palette and scans the Blade views. The mobile list's Documents link provides a local reference for a tinted indigo action.
- **Documented decisions** — Add color to the existing desktop icon buttons. The colors below are proposed for this request.
- **Governing owners and consumers** — `resources/views/purchase-requests/index.blade.php` supplies three icon-only links through `x-document-action`. `resources/views/components/document-action.blade.php` gives all three the same white secondary treatment today. The component also renders actions inside the PR overview. Mobile cards render separately in `resources/views/purchase-requests/_mobile-list.blade.php`.
- **Explicit exceptions** — None documented.

## Implementation

1. Apply the following palette to the desktop row actions. Use lightly tinted surfaces with darker icons so the controls read clearly next to status chips.

   | Action | Background | Icon | Border | Hover |
   | --- | --- | --- | --- | --- |
   | Documents and desktop View | `bg-indigo-50` | `text-indigo-700` | `border-indigo-200` | `hover:bg-indigo-100` |
   | Edit | `bg-teal-50` | `text-teal-700` | `border-teal-200` | `hover:bg-teal-100` |
   | View logs | `bg-violet-50` | `text-violet-700` | `border-violet-200` | `hover:bg-violet-100` |

2. Add an optional color variant to `x-document-action` and opt in at the three desktop call sites in `index.blade.php`. Define the utilities as complete class strings so Tailwind includes them. Apply one color branch per control to avoid competing background, border, and text classes. Callers that use the existing default or primary treatment continue to receive their current classes.
3. Keep the 36 px controls, three existing icons, labels and tooltips, and visible keyboard focus. Keep Documents bound to the modal, Edit and View logs bound to their existing routes, and the current permission checks. Apply this treatment to the desktop table only.

## Verification

- Inspect a regular row and a row with fewer actions around the desktop breakpoint and at 1149 px. Verify distinct fills, legible strokes, one-line alignment, and visible hover and keyboard focus on white rows and hovered rows.
- Activate Documents by keyboard, close the modal, and verify focus returns to its icon. Check Edit and View logs and their existing destinations, and confirm the 390 px mobile cards still show text labels.
