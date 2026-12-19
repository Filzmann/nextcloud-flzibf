<?php

declare(strict_types=1);

namespace OCA\Flzibf\Privacy;

use InvalidArgumentException;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataEntry;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataPage;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataProvider;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
use OCA\FlzDataProtection\PublicApi\V1\ProviderDescriptor;

/**
 * Art. 15/20-Auskunft der IBF-App. Subject-Typen:
 * - nextcloud-user: Admin-Vollzugriffs-Historie (flzibf_admin_access)
 * - ibf-anmeldung: eigene Fortbildungsanmeldungen, Kennung = normalisierte E-Mail
 * Unbekannte Typen => not_applicable; Cursor-Paging wird nicht unterstützt.
 */
final class IbfPersonalDataProvider implements PersonalDataProvider {
    public function __construct(private IbfPrivacySource $source) {}

    public function descriptor(): ProviderDescriptor {
        return new ProviderDescriptor('flzibf', 'Filzmann IBF', '1.0', ['nextcloud-user', 'ibf-anmeldung'], ['personal-data'], 500);
    }

    public function collect(PersonalDataRequest $request): PersonalDataPage {
        $subjectType = $request->subject()->subjectType();
        if (!in_array($subjectType, ['nextcloud-user', 'ibf-anmeldung'], true)) {
            return new PersonalDataPage('not_applicable');
        }
        if ($request->cursor() !== null) throw new InvalidArgumentException('Filzmann IBF unterstützt kein Cursor-Paging.');
        $rows = $subjectType === 'ibf-anmeldung'
            ? $this->source->forRegistration($request->subject()->subjectId(), $request->pageLimit() + 1)
            : $this->source->forSubject($request->subject()->subjectId(), $request->pageLimit() + 1);
        $limited = count($rows) > $request->pageLimit();
        if ($limited) $rows = array_slice($rows, 0, $request->pageLimit());
        $items = array_map(fn(array $row): PersonalDataEntry => $this->item($row), $rows);
        if ($items === []) return new PersonalDataPage('not_applicable');
        return new PersonalDataPage($limited ? 'partial' : 'complete', $items, $limited ? ['Ausgabelimit erreicht; weitere IBF-Bezüge können vorhanden sein.'] : []);
    }

    /** @param array<string, mixed> $row */
    private function item(array $row): PersonalDataEntry {
        return match ((string)($row['kind'] ?? '')) {
            'registration' => $this->registration($row),
            default => $this->adminAccess($row),
        };
    }

    /** @param array<string, mixed> $row */
    private function registration(array $row): PersonalDataEntry {
        return new PersonalDataEntry(
            categoryId: 'ibf_registration',
            categoryLabel: 'IBF-Fortbildungsanmeldung',
            reference: 'ibf-anmeldung:' . (int)$row['id'],
            summary: 'Anmeldung zur Fortbildung „' . (string)($row['fortbildung_title'] ?? '') . '“ (' . (string)$row['status'] . ')',
            purpose: 'Durchführung und Verwaltung innerbetrieblicher Fortbildungen (ibf-wp-sync-v1)',
            source: 'Signierte WordPress-Webhooks (flz_ibf_anmeldung) bzw. IBF-Planungsoberfläche; Tabelle flzibf_anmeldungen',
            recipientCategories: ['Betroffene Person', 'Berechtigte IBF-Planungsrollen', 'WordPress-Quellsystem (signierte Rückmeldungen)'],
            retention: 'Löschung P3Y nach Veranstaltungsende (Retention-Policy ibf_registration_after_training_plus_three_years); in WordPress nach ACK nur pseudonyme Referenzen.',
            thirdCountryTransfer: 'Kein Drittlandtransfer vorgesehen (WordPress und Nextcloud auf Servern des Verantwortlichen).',
            automatedDecision: 'Keine automatisierte Entscheidung mit rechtlicher oder vergleichbar erheblicher Wirkung; Last-Write-Wins dient nur der Synchronisation.',
            thirdPartyContentNotice: 'Keine Kennungen anderer Personen werden ausgegeben.',
            attributes: [
                'Fortbildung' => (string)($row['fortbildung_title'] ?? ''),
                'WP-Anmeldungs-ID' => (string)($row['wp_anmeldung_id'] ?? ''),
                'Name' => (string)($row['name'] ?? ''),
                'E-Mail' => (string)($row['email'] ?? ''),
                'Status' => (string)($row['status'] ?? ''),
                'Notiz' => (string)($row['notiz'] ?? ''),
                'Zusatzfelder' => (string)($row['felder'] ?? ''),
                'Angelegt (Quelle)' => self::dateTime($row['source_created_at'] ?? null),
                'Geändert (Quelle)' => self::dateTime($row['source_updated_at'] ?? null),
            ],
        );
    }

    /** @param array<string, mixed> $row */
    private function adminAccess(array $row): PersonalDataEntry {
        $subjectRoles = [];
        foreach (['target_uid' => 'Ziel der Vollzugriffsfreigabe', 'granted_by' => 'Freigebendes Mitglied von Datenschutzbeauftragte', 'revoked_by' => 'Widerrufendes Mitglied von Datenschutzbeauftragte'] as $field => $label) {
            if (($row[$field] ?? null) === ($row['subject_uid'] ?? null)) $subjectRoles[] = $label;
        }
        $actualEnd = $row['revoked_at'] ?? $row['ends_at'];
        return new PersonalDataEntry(
            categoryId: 'admin-access',
            categoryLabel: 'Zeitlich begrenzter Admin-Vollzugriff',
            reference: 'admin-access:' . (int)$row['id'],
            summary: 'Admin-Vollzugriff vom ' . self::dateTime($row['starts_at'] ?? null),
            purpose: 'Nachweis einer zeitlich begrenzten administrativen IBF-Freigabe (ADR 0004, max. 24 h)',
            source: 'Freigabesteuerung in der IBF-Fachoberfläche; Tabelle flzibf_admin_access',
            recipientCategories: ['Betroffene Person und ausdrücklich berechtigte Datenschutz-Prüfrolle'],
            retention: 'Keine feste Löschfrist festgelegt; die sicherheitsrelevante Freigabehistorie bleibt bis zu einer gesonderten Aufbewahrungsentscheidung erhalten.',
            thirdCountryTransfer: 'flzibf sieht keine Drittlandübermittlung vor.',
            automatedDecision: 'Der Server beendet den Vollzugriff spätestens nach 24 Stunden automatisch.',
            thirdPartyContentNotice: 'Kennungen anderer beteiligter Personen werden nicht ausgegeben.',
            attributes: [
                'Eigene Rolle im Vorgang' => implode(', ', $subjectRoles),
                'Beginn' => self::dateTime($row['starts_at'] ?? null),
                'Geplantes Ende' => self::dateTime($row['ends_at'] ?? null),
                'Tatsächliches Ende' => self::dateTime($actualEnd),
                'Status' => ($row['revoked_at'] ?? null) === null ? 'planmäßig beendet oder noch aktiv' : 'widerrufen',
            ],
        );
    }

    private static function dateTime(mixed $value): string {
        if ($value instanceof \DateTimeInterface) return $value->format(DATE_ATOM);
        $timestamp = strtotime((string)$value);
        return $timestamp === false ? (string)$value : date(DATE_ATOM, $timestamp);
    }
}
