# Filzmann IBF

IBF (Integrationsbegleitungs-/Integrationsfachstelle) unterstützt die Begleitung von
Personen im Integrationsprozess: Anmeldungen, WordPress-Connector-Hinweis und
Teilnehmerübersichten.

## Für Anwenderinnen und Anwender

### Übersicht (Hauptansicht)

Die Hauptansicht zeigt die IBF-Übersicht mit den relevanten Bereichen: Anmeldungen,
Teilnehmer und Vermittlungsstände.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Bedienung

In der Bedienansicht bearbeiten Sie Anmeldungen und Fälle; der Hinweis auf den
WordPress-Connector und das zugehörige Plugin ist als eigener Abschnitt sichtbar.

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Einrichtung

Aktivieren Sie die App. Die Admin-Einstellungen (u. a. Demo-Bereich als
IIconSection) richten Sie in der App-Verwaltung bzw. im eigenen Admin-Bereich ein.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flzibf:demo:seed` / `occ flzibf:demo:cleanup`; zentral (de-)aktivierbar über
`flz_organization`.

### Querverträge zu anderen Apps

- **flzrecruitment** kann Bewerbungsdaten über `ApplicationHiredEvent` (V1) melden;
  IBF konsumiert solche Events fail-closed.
- **flz_data_protection** bündelt Auskunft/Retention, **flz_permission_matrix**
  die Berechtigungen, **orgsuite** die gemeinsame Navigation.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- `IbfParticipantCountsCapability` und `ProductFamilyCapability` (Version 1.0),
  Produktfamilie `flz`.
- Consumer öffentlicher V1-Events (z. B. `ApplicationHiredEvent` aus
  flzrecruitment); fail-closed ohne Provider, additive Änderungen, deny by
  default — siehe `docs/contracts/public-v1-registry.md` (Parent).
- Demo-Content-Vertrag DC-01: `flzibf:demo:seed` / `flzibf:demo:cleanup`.

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
