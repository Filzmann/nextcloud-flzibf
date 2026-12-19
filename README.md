# Nextcloud App: flzibf

## Overview

**flzibf** is the Filzmann Local Zero (FLZ) app for the IBF domain (interne
Fortbildungen). Since contract version `ibf-wp-sync-v1` v1.4 it is the canonical
Nextcloud side for IBF planning data: course master data, dates, registrations and
sync state live in its own tables (`flzibf_*`), mirrored from the WordPress plugin
`flz_ibf_anmeldung` (WP-Repo `projects/tagore`) via signed webhooks
(`/apps/flzibf/api/ibf-sync/webhook|health`).

The app is registered within the FLZ product family `flz` (order 87) and contributes
a dedicated suite-menu entry. It publishes participant counts to `flzbqplanung` as
aggregates only, via the capability contract `ibf-participant-counts-v1` (fail-closed
consumer). It also mirrors the temporary admin full access feature
(table `flzibf_admin_access`, group `Datenschutzbeauftragte`, max 24 h, ADR 0004).

This repository is part of the Parent workspace `/home/filzmann/projects/br-nextcloud-apps`.

## Dokumentation

| Document | Purpose |
|----------|---------|
| ROADMAP.md | Open work, scheduled and gated items |
| CHANGELOG.md | Completed changes per release |
| AGENTS.md | Binding work, security, architecture and verification rules for this repository |
| docs/architecture.md | Detailed app architecture and contracts |
| docs/ibf-wp-sync-v1.md | Canonical WP sync contract `ibf-wp-sync-v1` (v1.4) |
| docs/manual-acceptance.md | Repeatable manual acceptance checks and Bedienungsregression evidence |

## Installation

1. Clone this repository into the Parent workspace at `br-nextcloud-apps/flzibf`.
2. Ensure DDEV is available and switch to the `nextcloud-dev` workspace root.
3. Run `ddev start` once to prepare the Nextcloud environment.
4. Enable the app in Nextcloud UI or via `ddev exec occ app:enable flzibf`.
5. Set the sync AppConfig under the `flzibf` app (secret NEW — never read from flzbqplanung):
   - `ddev exec occ config:app:set flzibf ibf_sync_enabled --value 1`
   - `ddev exec occ config:app:set flzibf ibf_sync_wp_url --value https://wordpress.example/wp-json/flz-ibf/v1`
   - `ddev exec occ config:app:set flzibf ibf_sync_secret --value <new-random-secret>`
6. Open the app at `https://nextcloud-dev.ddev.site/apps/flzibf/`.

## Running Tests

- PHP tests: `php tests/run.php`
- JavaScript tests: `node tests/run-js.mjs`

See `AGENTS.md` for detailed gates and required preparation.

## Links

- FLZ product catalog entry: `flz` family, ORDER 87
- Local L10n domain: `flzibf`
- App ID: `flzibf`
- DDEV mount: `/var/www/html/html/custom_apps/flzibf`
- App URL: `https://nextcloud-dev.ddev.site/apps/flzibf/`

*Parent workspace wird über den lokalen VS-Code workspace geöffnet.*

---

*Document responsibility: README.md describes the current usable state and entry points.*
