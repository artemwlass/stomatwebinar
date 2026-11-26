# Package purchase repair

Goal: purchase a series as one named product at its configured current price, with editable contents, and grant every included webinar.

Design: retain Webinar + seriesWebinars as the source of truth. Add nullable plain-text package_description; fall back to selected titles. Render a dedicated series summary instead of stale single-webinar content. Use one cart builder from public and account entry points. Preserve existing 31-day access policy and existing perpetual access. Do not change production records or external credentials.

- [x] Reproduce package page, cart contents, account CTA, group-less checkout and payment callback failures with transactional tests.
- [x] Add description migration/admin field and shared cart builder; render package details and cart description.
- [x] Connect account purchase CTA to package cart and package page; auto-open existing cart there.
- [x] Fix package checkout null group and callback event argument; ensure child groups receive access.
- [x] Run regression/full tests, apply additive local migration, inspect browser flow and diff.

Final scope: replace only series hero/discount blocks with the canonical package summary, preserving other configured landing sections. Reviewer finding addressed: missing parent group is allowed only for packages. Full suite: 10 tests, 41 assertions passed; frontend build passed; browser confirmed one package at 1200 UAH with both included titles.

Risks to check: stale content prices, blank manual description, no parent/child group, duplicate cart clicks, inactive purchased webinar, repeated callback, ordinary single-webinar purchase.
