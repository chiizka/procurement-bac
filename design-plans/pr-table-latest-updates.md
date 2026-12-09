# Latest updates on the Purchase Requests table

Baseline commit `f14966f`. Use the activity data established in the [PR Logs plan](pr-logs.md).

## Current interface

`PurchaseRequestController::index` loads the paginated PR list and its workflow relations, sorted by PR date and ID. `resources/views/purchase-requests/index.blade.php` owns the desktop table and indented group lot rows. `_mobile-list.blade.php` owns the mobile cards. Keep the existing table header, text styles, card layout, status badges, and responsive branches. No design exceptions are documented.

## Implementation

- Rename Date to PR date. Add Latest updates between Status and the row actions. Show the latest event, actor, and PHT date/time for BAC, Procurement, and Admin. Present the same details and a View logs link on mobile cards. Use No activity recorded for an eligible item with no attributable event in the log data.
- Use the same event scope and chronology as PR Logs, including related document activity and detailed item-only edits. Fetch data for the visible list page in batches. Preserve the existing search, PR date sorting, group membership handling, pagination, and status actions.
- On the group row use the newest event in the group and its member PRs. For lots, reuse `LotWorkflow::rfqsForLot` and existing document relationships. Display only events that can be mapped reliably to that lot. A sibling lot event must never be shown as the selected lot's activity.
- Make the desktop Logs action available under the Logs authorization even when Edit is unavailable. Use the same search and page context on desktop and mobile links.

## Verification

Compare desktop and mobile summaries with the first unfiltered event in Logs for a regular and a group PR. Verify that dated item-only activity wins over older events, different lots show their own updates, no-event rows show the empty text, and the list order stays by PR date. Test a long actor name and document label, the existing search control, and the mobile View logs round trip. Visually inspect the desktop table around 1150 px and the mobile card at 390 px for wrapping, status readability, and reachable actions.
