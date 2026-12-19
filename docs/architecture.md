# Architecture – flzibf

## Canonical IDs and Contracts

| Area | ID / Contract | Status |
|------|---------------|--------|
| App ID | flzibf | fixed |
| L10n Domain | flzibf | fixed |
| Namespace | `OCA\Flzibf` | fixed |
| PHP Namespace Prefix | `OCA\\Flzibf` | fixed |
| DDEV mount point | `/var/www/html/html/custom_apps/flzibf` | fixed |
| Product family | flz | fixed |
| Family constant FAMILY | `'flz'` | fixed |
| Order within family (unique) | `87` | fixed |
| Suite menu entry | enabled | fixed |
| Standard route | `flzibf.page.index` | fixed |
| WP-Sync-Vertrag | `ibf-wp-sync-v1` (aktuell v1.4), kanonisch in `docs/ibf-wp-sync-v1.md` | fixed |
| Participant-Counts-Vertrag | `ibf-participant-counts-v1` (Provider: diese App; Consumer: flzbqplanung fail-closed) | fixed |

## Runtime and Build Dependencies

- **Bundle dependency:** `flz_shared` (category A bundled library, namespace-isolated via local Composer autoloader)
- Nextcloud core: 33 <= x <= 35
- PHP: 8.3 <= x <= 8.4
- Optional runtime dependency: `flz_organization` (V1-Snapshot der Organigramm-Rollen; fehlt der Snapshot, wird `ibf_planning` verweigert — fail-closed)

**Decision source:** App-local `AGENTS.md`

## Domain and Data Model

`flzibf` ist die kanonische Nextcloud-Seite für IBF (interne Fortbildungen): Stammdaten,
Termine, Anmeldungen und Sync-State liegen in eigenen Tabellen (`flzibf_fortbildungen`,
`flzibf_termine`, `flzibf_anmeldungen`, `flzibf_sync_state` — Migrationen
`Version000001Date202701010001`–`...0004`), gespiegelt aus dem WordPress-Plugin
`flz_ibf_anmeldung` (Repo `projects/tagore`) gemäß Vertrag `ibf-wp-sync-v1` v1.4
(Endpunkte `/apps/flzibf/api/ibf-sync/webhook|health`, HMAC-SHA256-Signatur über
`{timestamp}.{body}`, Replay-Fenster 300 s). Die Alt-Tabellen `flz_bq_ibf_*` in
flzbqplanung werden dort per Drop-Migration (E1) entfernt.

- **Webhook-Eingang:** `IbfWebhookController` (POST `/api/ibf-sync/webhook|health`) —
  Signaturprüfung (`lib/Sync/IbfSyncSignature`), Idempotenz über `wp_post_id` /
  `wp_anmeldung_id` und `flzibf_sync_state`, Verarbeitung in `IbfSyncService`.
- **REST-API:** `IbfController` (`/api/ibf/*`: Fortbildungen, Termine, Anmeldungen,
  Status-Updates, initialer Pull) — Autorisierung über `AuthorizationService`.
- **Admin-Vollzugriff (gespiegelt, ADR 0004):** Tabelle `flzibf_admin_access`
  (Migration `Version000002Date202701010001`), Gruppe `Datenschutzbeauftragte`,
  max. 24 h Laufzeit; Controller `TemporaryAdminAccessController`
  (`/api/admin/full-access*`). Spiegelung aus flzbqplanung, eigene Tabelle.

## Authorization and Permissions

- `AuthorizationService`: Fähigkeit `ibf_planning`, default-mapped auf die semantischen
  Organigrammrollen `deputy_pdl` / `pdl` (Konfig-Schlüssel `permission_roles_ibf_planning`)
  aus dem `flz_organization`-V1-Snapshot (`UnifiedOrganizationSnapshotSource` /
  `OrganizationRolePolicy`). Fehlender oder ungültiger Snapshot => deny (fail-closed).
  Zusätzlich: `ADMIN` (Server-Admin) sowie temporärer Admin-Vollzugriff (Grant in
  `flzibf_admin_access` erforderlich).
- `IbfPermissionProvider` registriert die Regeln `ibf.planning.manage` und
  `ibf.admin_access.manage` (Listener `IbfPermissionProviderListener`).

## Capabilities (Provider)

- `ProductFamilyCapability` — ProductFamily-V1-Vertrag (FAMILY/ORDER/ROUTE/MENU).
- `IbfParticipantCountsCapability` — Vertrag `ibf-participant-counts-v1`: liefert NUR
  Aggregate (`counts`: Fortbildungs-Titel => Anzahl aktiver Anmeldungen), keine
  personenbezogenen Daten. flzbqplanung konsumiert fail-closed (App/Capability fehlt
  => 0 bzw. ausgeblendet; Standalone bleibt gültig).
- Registrierung in `AppInfo/Application.php` via `registerCapability()` plus Listener
  (`StandaloneNavigationListener`).

## Data and Privacy

- `IbfPersonalDataProvider` (Subject-Typen `nextcloud-user` und `ibf-anmeldung`,
  Kennung = E-Mail-Adresse) mit `IbfPrivacySource` / `NextcloudIbfPrivacySource` —
  liest ausschließlich die Tabellen `flzibf_anmeldungen` / `flzibf_fortbildungen`;
  KEIN SQL-/Reflection-/Datei-Fallback (Negativtests in `tests/Z4IbfCompletionContractTest.php`).
- `IbfProcessingMetadataProvider` mit eigenem Katalog `resources/privacy-processing.json`
  (app_id `flzibf`; processing_id `ibf_registration_sync` beibehalten, Retention-Policy-ID
  aus flzbqplanung übernommen; zusätzlich `temporary_admin_full_access`).
- Listener: `IbfPrivacyProviderListener`, `IbfProcessingMetadataProviderListener`.

## Security and Access Control

- Server-side enforcement (deny by default); CSRF-Schutz für mutierende Routen;
  UI-Sichtbarkeit impliziert keine Zugriffsrechte.
- Webhook-Signatur: HMAC-SHA256, Secret unter AppConfig `flzibf`/`ibf_sync_secret`
  (bei der Einrichtung NEU setzen — nie aus flzbqplanung übernehmen).
- Dual-Send-Übergang: WP sendet während des Cutover an beide NC-Adressen; NC-seitig
  ist ab v1.4 nur noch flzibf aktiv. WP-seitiger Cutover ist eigener Auftrag im
  WP-Repo `projects/tagore` (bleibt unberührt).

## UI and Accessibility Baseline

- PSR-12 coding standard locally concretized (parent allows this local override).
- Semantic HTML, keyboard navigation, visible focus, meaningful labels, contrast.
- App root scroll container: `height:100%; min-height:0; overflow-y:auto; box-sizing:border-box;`
- Responsive tables scroll horizontally in an inner wrapper.
- UI: `templates/index.php` + Partials (`hero`, `panel-ibf`, `admin-access-overlay`);
  JS: `js/main.js`, `js/ibf.js` (Root `#flzibf-app`, `OC.generateUrl('/apps/flzibf'+…)`),
  `js/admin-access.js`; CSS: `css/style.css` (Präfix `bq-ibf-*` historisch bedingt).

## ProductFamily V1 Contract Compliance

The app implements the Filzmann ProductFamily V1 contract by declaring and registering:

- `OCA\Flzibf\ProductFamily\ProductFamily` constants (FAMILY, ORDER, ROUTE, MENU)
- `OCA\Flzibf\Capability\ProductFamilyCapability` returning payload
- Registration via `$container->registerCapability()` and static capability manager registration in `Application.php`.

Provider contract test: Parent `tests/product-family-v1-contract.php` (app-übergreifend).

## Documentation Index within this Repo

| Document | Purpose |
|----------|---------|
| README.md | Current usable state |
| ROADMAP.md | Open items |
| CHANGELOG.md | Released changes |
| AGENTS.md | Binding work/security/architecture/verification rules |
| docs/manual-acceptance.md | Manual acceptance checks |
| docs/architecture.md | Architecture details and decisions |
| docs/ibf-wp-sync-v1.md | Kanonischer WP-Sync-Vertrag `ibf-wp-sync-v1` (v1.4) |

---

*Document responsibility: docs/architecture.md is authoritative for architecture decisions and contracts within this repository while this app is in the Entwicklung phase.*
