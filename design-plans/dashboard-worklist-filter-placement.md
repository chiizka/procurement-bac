# Dashboard chart and worklist filtering

Baseline `c6a3a31a3d2ff4862ea26a993e7eb221df18818e` plus the working-tree dashboard implementation. Scope is `/dashboard` for Admin, BAC, Procurement, and End User.

## Design language

`DashboardController::__invoke()` handles the `stage` query separately from the reporting `month` query. In `resources/views/dashboard.blade.php`, the workload chart and worklist render in separate cards. Chart links use the dashboard URL with the current month, a stage, and the `#worklist` fragment. Quick access shortcuts reuse that route pattern. The trend chart has no stage navigation.

## Implementation

1. Make the workload chart a read-only summary. Render each row with a visible stage label, bar, and count, with a subtle visual highlight on pointer hover. Remove navigation, click cues, and selected-link treatment from the chart. Change the chart subtitle to describe current workload or request status.
2. Move stage selection to a labeled filter in the worklist header. Include an all-items option that clears the filter. Reuse the existing `stage` query and labels, with role-appropriate options. For Procurement, show **PO / JO worklist** and **Order drafts** as the destinations they actually represent. Keep BAC's **Review submitted PRs** and End User's **Requests needing changes** selectable from the worklist as well.
3. Preserve the selected reporting month when applying or clearing a worklist filter. Reset pagination on a filter change, and retain both query parameters on subsequent pagination. Keep Quick Access shortcuts and existing filtered dashboard links working. Leave reporting totals, trend, open counts, and recent activity on their current data scopes.

## Verification

Use Playwright to hover and click a chart row at desktop and tap it on mobile. Confirm the URL and worklist stay the same and chart rows do not take keyboard focus. Filter and clear from the worklist for each role. Check Procurement’s **Find order drafts** shortcut with a month selected, one empty filtered result, and pagination on a populated worklist. Verify the month stays selected and the monthly totals and trend stay consistent when switching worklist filters.
