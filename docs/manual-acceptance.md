# Manual Acceptance – flzibf

This document records repeatable manual checks and **Bedienungsregression** evidence per release.

## Local Prerequisites

- DDEV and Nextcloud `nextcloud-dev` workspace available and started once.
- Parent workspace `/home/filzmann/projects/br-nextcloud-apps/` is the active checkout.
- App repository `/home/filzmann/projects/br-nextcloud-apps/flzibf` is present.

## Fresh Install Smoke

1. `ddev exec occ maintenance:install --admin-user admin --admin-pass admin` (if empty instance)
2. `ddev exec occ app:enable flzibf`
3. Open `https://nextcloud-dev.ddev.site/apps/flzibf/` — page must load without runtime exceptions (white page or server error fails the check).
4. Assert no Nextcloud core or PHP error is shown in the UI.

Expected: green page or app skeleton without persisted user data.

## Navigation Entry Present

- Open Nextcloud top menu (suite navigation), expect a visible entry for the app labeled **flzibf** (order within family 87).
- Click the entry — must navigate to `https://nextcloud-dev.ddev.site/apps/flzibf/` without 404.

## Accessibility Quick Smokes (no automatic gate yet)

- Keyboard-only navigation to the suite menu, app entry, and focus visible within the app scroll container.
- Tab order and heading structure must not trap keyboard users.

## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung: kein freigegebener Tag vorhanden; Entwicklungsreferenzstand = IBF-Übernahme aus flzbqplanung (Parent-Workspace, 2026-12-19), Nextcloud 34 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | IBF-Übersicht: Fortbildungen, Termine, Anmeldungen laden und bedienen | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | Fortbildung anlegen/bearbeiten/löschen inkl. Terminblöcken und signiertem Rückkanal | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | Statusänderung einer Anmeldung (Rückkanal an WordPress) | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

## Next Steps Tracking

All manual baseline checks are documented here. Additional manual tests go to `ROADMAP.md` backlog.

---
*Document responsibility: manual-acceptance.md records only repeatable manual checks and Bedienungsregression evidence per release.*

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get flzibf enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/flzibf/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- Keine app-spezifischen DDEV-Smoke-Skripte vorhanden; Abdeckung über PHP-/JS-Suiten und Browser-Pass.


Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh flzibf
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.
