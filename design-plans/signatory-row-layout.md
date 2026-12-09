# TWG and Abstract signatory layout

Baseline `f14966f` plus the working-tree signing-time feature. The selected change applies to editable signatory rows in the procurement document workflow.

## Design language

- Audited surface — TWG report and Abstract create and edit signatory sections.
- Design sources — `resources/views/twg-reports/_form.blade.php` and `resources/views/abstracts/_form.blade.php`, rendered through their respective create and edit views. The PR form's Signatories section demonstrates keeping each signer's date and time in the corresponding desktop row. The TWG Findings section demonstrates the same editor's inline desktop Remove action.
- Governing owners — The existing Blade grids, local input classes, and Alpine repeaters own the presentation and controls.
- Explicit exceptions — None documented.

## Findings

| Problem | Evidence | Proposed change | Scope | Confidence |
| --- | --- | --- | --- | --- |
| Each signing time and Remove action wrap onto a second desktop row. On mobile, the next signer starts with the same spacing as fields within the current signer. | At 1163 px on TWG report 3, the role, name, and position occupy 11 of 12 grid tracks. The date wraps to the left edge and Remove stays at the far right. At 390 px, signers share an uninterrupted stack. The Abstract Blade grid similarly consumes 11 tracks before the date. The PR Signatories section visibly groups date and identity in one row. | Use one responsive field group per signer. At desktop width, align Role, Full name, Position, Date and time signed (PHT), and Remove in the same row. Below the desktop breakpoint, wrap the labeled fields inside that signer group and visually separate adjacent signers. | TWG and BAC repeaters | High |

## Implementation

- Retain existing containers, colors, typography, input classes, native datetime input, roles, form data names, values, and Alpine actions. Use responsive Tailwind grid utilities and the existing gray separator color. The date control needs enough width to display its native date and time together.
- Give role, name, and position visible labels that work on a phone. Keep Remove within the signer group and aligned with the controls at desktop width.
- On the Abstract, keep the Head of the Procuring Entity as its own group below the BAC list and align its name and signing time on wider displays.
- Limit the diff to layout and field labels in these two Blade partials. Prior changes in the working tree belong to the existing feature.

## Verification

Inspect populated TWG and Abstract rows at 1163 px and 390 px. At desktop width compare control edges and input baselines and check that date text and Remove fit. At phone width check that labels stay with their controls and a separator marks the next signer. Add a signer, change the role, enter a sample datetime, remove that signer, and verify adjacent rows retain their data. Verify the Head of the Procuring Entity form pair. Use a temporary browser tab without submitting live forms, and run the document edit regression tests.
