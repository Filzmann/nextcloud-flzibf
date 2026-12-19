# ROADMAP – flzibf

This document tracks open, postponed or gated items for the flzibf app.

## Current Phase

Development (dev). IBF domain is functionally complete in this app (migrated from
flzbqplanung, contract `ibf-wp-sync-v1` v1.4). Reinstall is the standard upgrade path
for pre-release states; see `AGENTS.md` Low-Code-Provisioning.

## Open Items

- [ ] WP-side cutover to the new NC endpoints: the WordPress plugin `flz_ibf_anmeldung` (WP-Repo `projects/tagore`) currently dual-sends; switching it to `/apps/flzibf/api/ibf-sync/*` only is a separate order in that repo and is intentionally NOT part of this app's changes.
- [ ] Product catalog bundle flags: `fullSuiteBundle` / `productBundle` for `flz_ibf` remain `false` until release maturity (release-gate decision in the Parent `orgsuite/resources/flz-product-catalog.json`).
- [ ] First tagged release (version number + release archive per Parent release scripts) once the WP cutover and bundle-flag decisions are done.
- [ ] Optional: extend manual acceptance (`docs/manual-acceptance.md`) with a webhook signature roundtrip against the live DDEV instance after each deploy of `nextcloud-dev`.

## Milestones

No milestones set; use backlog grooming session.

---
*Document responsibility: ROADMAP.md covers only open, backlogged or gated items and decisions.*
