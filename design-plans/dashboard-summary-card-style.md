# Dashboard summary card style

Baseline `c6a3a31a3d2ff4862ea26a993e7eb221df18818e` plus the working-tree dashboard implementation. Scope is `/dashboard` for Admin, BAC, Procurement, and End User.

## Design language

The dashboard route renders `resources/views/dashboard.blade.php` through `x-app-layout`. All four roles render the same `.dash-metric` markup. The first card gets a dark gradient, white text, and a darkened footer and icon through `.dash-metric:first-child` selectors. The user selected that difference for removal.

## Implementation

Reuse the white background, dark text, subtle border, and light footer already used by the other summary cards. Remove the first-card gradient and its text and footer color overrides. Give the first icon an indigo tint on a light surface alongside the existing teal and amber treatments. Preserve all role-specific measures, scope labels, card sizing, and responsive stacking.

## Verification

Use Playwright to compare the three summary cards at desktop and 390 px across all roles. Check All time and a selected month so both the period footer and Open now footers stay readable. Confirm all cards share the same surface and borders.
