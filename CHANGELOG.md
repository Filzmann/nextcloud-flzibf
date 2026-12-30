# CHANGELOG – flzibf

All notable changes to this app will be documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/) and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

- Capability-Brücke (2026-12-29): Neue Konstantenklasse `lib/Permission/IbfCapability.php` verknüpft die Runtime-Capability `AuthorizationService::IBF_PLANNING` über `RUNTIME_KEY_MAP` mit genau dem Matrix-Key `ibf.planning.manage`, den `IbfPermissionProvider` projiziert; Admin-Access-Keys kommen ebenfalls aus der Konstantenklasse. Vertragstest `tests/Z5IbfCapabilityContractTest.php` sichert die vollständige Abdeckung beider Richtungen. PHP- und JS-Suite grün.

- - Graduelle Berechtigungen (2026-12-29, Simon): Admin-Vollzugriff aufgeteilt — `ibf.admin_access.manage` (Freigaben erteilen/widerrufen) und `ibf.admin_access.read` (Historie lesen). Test: Z4IbfCompletionContractTest, PHP-Suite grün.

- Rollenschlüssel-Nutzung an flz_organization gemeldet: Neuer optionaler Provider-Listener `lib/Listener/OrganizationRoleUsageQueryListener.php` beantwortet das öffentliche `OrganizationRoleUsageQueryEvent` (V1) mit allen persistiert verwendeten Rollenschlüsseln (`RoleSettingsService::allUsedRoleKeys()`, Default `deputy_pdl`/`pdl` bzw. gespeicherte Zuordnung). Unbedingte Registrierung in `Application::register` (kein `class_exists`-Guard — Boot-Reihenfolge; Standalone: Event wird nie dispatcht, instanceof-Prüfung im Listener). Damit sperrt flz_organization die Bearbeitung verwendeter Rollenschlüssel. Test: `tests/ZOrganizationRoleUsageQueryListenerTest.php`; PHP-Suite grün (67 passed, 0 failed).

- FR-02 Teil 4 (2026-12-20): Öffentlicher V1-Handshake vollständig — neue `lib/PublicApi/V1/Contract.php` (APP_ID/VERSION `1.0`/`supports()`), `ProductFamilyCapability` deklariert additiv `version = Contract::VERSION`; bestehende Vertragskonstanten (`CONTRACT_VERSION`) an `Contract::VERSION` gekoppelt. Test: `tests/Contract/ProductFamilyCapabilityV1ContractTest.php` (Handshake, Version im Payload, exakte V1-Schlüsselmenge); PHP-Suite grün.

### Added

- IBF domain fully migrated from `flzbqplanung` into this app (App-ID `flzibf`): `IbfController`, `IbfWebhookController`, IBF services (`IbfSyncService`, `IbfInitialSyncService`, `IbfOutboundSyncService`), `IbfSyncRepository`, `lib/Sync/*` (`IbfSyncConfig`, `IbfSyncSignature`).
- Tables `flzibf_fortbildungen`, `flzibf_termine`, `flzibf_anmeldungen`, `flzibf_sync_state` (migrations `Version000001Date202701010001`–`...0004`) plus mirrored temporary admin access table `flzibf_admin_access` (`Version000002Date202701010001`, group `Datenschutzbeauftragte`, max 24 h, ADR 0004).
- Routes: page `flzibf.page.index`; `/api/ibf-sync/webhook|health` (POST, HMAC-SHA256, Replay-Fenster 300 s); `/api/ibf/*`; `/api/admin/full-access*`.
- Authorization: `AuthorizationService` with capability `ibf_planning` default-mapped to org roles `deputy_pdl`/`pdl` from the `flz_organization` V1 snapshot (missing snapshot => deny); `IbfPermissionProvider` rules `ibf.planning.manage`, `ibf.admin_access.manage`.
- Capabilities: `ProductFamilyCapability` and `IbfParticipantCountsCapability` (contract `ibf-participant-counts-v1`, aggregates only, no personal data) — flzbqplanung consumes fail-closed.
- Privacy: `IbfPersonalDataProvider` (subject types `nextcloud-user`, `ibf-anmeldung`), `NextcloudIbfPrivacySource` (reads only `flzibf_*` tables, no fallbacks), `IbfProcessingMetadataProvider` with catalog `resources/privacy-processing.json` (app_id `flzibf`, processing_id `ibf_registration_sync` incl. retention policy ID retained).
- UI: `templates/index.php` + partials, `js/ibf.js`, `js/admin-access.js`, `js/main.js`, `css/style.css`; l10n de/en.
- Contract `ibf-wp-sync-v1` v1.4: canonical copy moved to `flzibf/docs/ibf-wp-sync-v1.md` (NC endpoints `/apps/flzibf/api/ibf-sync/*`, tables `flzibf_*`, AppConfig under `flzibf`).
- Tests: `php tests/run.php` (incl. `tests/Z4IbfCompletionContractTest.php`, `tests/IbfSyncContractTest.php`), `node tests/run-js.mjs`, `tests/nextcloud-compatibility-smoke.php`, `.github/workflows/tests.yml`.
- Demo-Content gemäß systemweitem Auftrag DC-01: `IbfDemoPackService` (implementiert `DemoContentPackInterface` V1 aus dem Vendor-Bundle, Pack-ID `flzibf-demo`) installiert über `IbfDemoDataService` ausschließlich synthetische Demo-IBF-Daten (2 Fortbildungen mit Demo-Marker `flz-demo`, 3 Termine, 3 Anmeldungen) plus das Demokonto `flz-demo-ibf-anmeldung` (Gruppe `flz-demo-ibf`) über `DemoAccountProvisioningService` (gemeinsame Suite-Registry); `cleanup()` räumt app-eigene Daten + Demokonten idempotent auf, Fremddaten bleiben unberührt. Admin-Auslöser: `DemoAdminController` (serverseitiger Admin-Check, CSRF, `confirmed===true` sonst 400, 403 für Nicht-Admins; Routen `/api/admin/demo-pack/install|cleanup`), occ-Commands `flzibf:demo:seed` / `flzibf:demo:cleanup`, Admin-Sektion (`DemoSection`/`DemoAdminSettings`, `templates/partials/admin/demo.php` + `js/admin-demo.js`) und `DemoContentStateChangedListener` (bildet `DemoContentStateChangedEvent` 1:1 auf den app-eigenen AppConfig-Status `demo_content_active` ab). Vendor-Bundle `flz_shared` neu gerollt (enthält jetzt `DemoContentPackInterface`, `DemoContentStateChangedEvent`, erweiterte `DemoAccountProvisioningService`).

### Changed

- ProductFamily V1 skeleton completed and wired to real capability/listener registration in `AppInfo/Application.php`.

### Deprecated

- Nothing yet.

### Removed

- Nothing yet (IBF code was removed from `flzbqplanung`, not from this app).

### Fixed

- `IbfSyncRepository` null-safe reads for nullable columns (`updated_at`, `name`, `email`, `status`).

### Security

- Webhook signature verification (HMAC-SHA256 over `{timestamp}.{body}`, headers `X-FLZ-Sync-Timestamp`, `X-FLZ-Sync-Signature: sha256=...`, 300 s replay window); secret stored only under flzibf AppConfig, never read from flzbqplanung.
- Fail-closed authorization and capability consumption; privacy providers without SQL/reflection/file fallbacks (negative tests).

---
*Document responsibility: CHANGELOG.md records only released changes per version; internal milestones stay in ROADMAP.md.*
