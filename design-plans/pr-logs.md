# Purchase request Logs

Baseline commit `f14966f`. Implement this plan before the [PR table plan](pr-table-latest-updates.md), which consumes the same activity data.

## Current interface

The PR Documents page renders `x-document-edit-logs` from `resources/views/purchase-requests/show.blade.php`. That component reads `DocumentEditLog`, including item changes, stored editor names, and before-and-after values. The separate PR Logs route renders `resources/views/activity-logs/purchase-request.blade.php` through `ActivityLogController::forPurchaseRequest`. It reads `ActivityLog`, includes group members, and abbreviates change values. The annotated PR displayed two RFQ creation events in Logs and an empty Edit history card. On desktop users can open Logs from the list. At 390 px the list cards expose Documents and Edit.

## Implementation

- Make the PR Logs route available to BAC, Procurement, and Admin. Apply the same authorization to all PR Logs links and actor details in the list. Preserve the separate global Activity Log authorization and existing document edit permissions.
- Combine PR-linked activity events with detailed edits across PR, RFQ, TWG, Abstract, PO, and JO. Preserve existing activity and historical edit records, including edits affecting only items or nested values. Group scope includes the group PR and its members. Preserve activity whose subject was subsequently deleted when the logged scope can still be established.
- Present a single event when the records from the two sources can be reliably matched to the same save. Preserve separate events where the relationship is uncertain. Do not infer the actor or timestamp from the document row. Use the stored editor name when available and a neutral missing-actor label when attribution is unavailable.
- Keep the document filter and pagination. Format timestamps in `Asia/Manila` and identify the time zone as PHT. Use `DocumentAudit::fieldLabel` and the existing edit history value treatment as references. Provide an expandable change view with the complete before-and-after values, including long or structured values and clear empty values.
- Add an authorized View logs link by Documents on the PR overview. Remove the inline Edit history card from that overview after equivalent history is available through Logs. Keep the shared history component for its other consumers.
- Reuse the list context convention in `PurchaseRequestController` and `DocumentNavigation`. Carry the search and PR list page through the Logs link, document filter, Logs pagination, and Back to list. Keep the Logs page number independent of the PR list page.

## Verification

Verify a header edit, an item-only edit, a historic detailed edit, a child document creation, a group/member event, and a PR with no events. When a save has matching summary and detail records, verify the single displayed event and its complete values. Exercise document filter and expansion, filtered pagination, the return link from a searched list page beyond page one, BAC/Procurement/Admin access, and direct access denial for a different role. Inspect the populated and expanded Logs views at desktop and 390 px, including a long value.
