# Dashboard welcome heading

Baseline `c6a3a31a3d2ff4862ea26a993e7eb221df18818e` plus the working-tree dashboard implementation. Scope is `/dashboard` for Admin, BAC, Procurement, and End User.

## Design language

The dashboard header in `resources/views/dashboard.blade.php` shows Overview for staff and My requests · Overview for End Users. It already has the authenticated `$user` and a role-specific subtitle.

## Implementation

Replace the header title with **Welcome back, {name}** using the escaped display name from `$user->name`. Keep the role-specific subtitle directly underneath and the existing Quick access controls next to the heading. Let longer names wrap inside the heading without pushing buttons out of the viewport. Use **Welcome back** if a display name is blank.

## Verification

Check the signed-in greeting and subtitle for all four roles. At 390 px, check wrapping with a long display name and that all header shortcuts remain visible and navigable.
