<?php

declare(strict_types=1);

namespace OCA\Flzibf\Service;

use OCA\Flzibf\Repository\IbfSyncRepository;

/**
 * Zweck: Legt die ausschließlich synthetischen Demo-IBF-Daten der App an
 * (Fortbildungen mit Terminblöcken und Anmeldungen) und räumt sie vollständig
 * wieder auf.
 * Vertrag: Demo-Datensätze sind am reservierten Kategorie-Marker 'flz-demo'
 * erkennbar; cleanup() entfernt nur Fortbildungen mit diesem Marker samt ihren
 * Terminen und Anmeldungen. Fremde Datensätze (ohne Marker) werden niemals
 * angefasst. install() ist idempotent (bestehende Demo-wp_post_id wird nicht
 * dupliziert). Es werden keine SQL-Fragmente aus Requestdaten verwendet — alle
 * Werte sind hier fest hinterlegte synthetische Konstanten.
 */
class IbfDemoDataService {
    /** Reservierter Kategorie-Marker für alle Demo-Fortbildungen dieser App. */
    public const DEMO_MARKER = 'flz-demo';

    /** Reservierter positiver wp_post_id-Bereich für Demo-Fortbildungen (WP-Post-IDs liegen real weit darunter). */
    private const DEMO_WP_POST_ID_BASE = 970000000001;

    /** Reservierter positiver wp_anmeldung_id-Bereich für Demo-Anmeldungen. */
    private const DEMO_WP_ANMELDUNG_ID_BASE = 970000000001;

    public function __construct(private IbfSyncRepository $repo) {}

    /**
     * Legt die synthetischen Demo-Daten an. Idempotent.
     *
     * @return array{fortbildungen:int,termine:int,anmeldungen:int}
     */
    public function install(): array {
        $fortbildungen = 0;
        $termine = 0;
        $anmeldungen = 0;
        $anmeldungId = self::DEMO_WP_ANMELDUNG_ID_BASE;
        foreach (self::demoFortbildungen() as $index => $demo) {
            $wpPostId = self::DEMO_WP_POST_ID_BASE + $index;
            if ($this->repo->findFortbildungByWpId($wpPostId) !== null) {
                continue; // idempotent: vorhandene Demo-Fortbildung nicht duplizieren
            }
            $fbId = $this->repo->upsertFortbildung([
                'wp_post_id' => $wpPostId,
                'title' => $demo['title'],
                'kurzbeschreibung' => $demo['kurzbeschreibung'],
                'zielgruppe' => $demo['zielgruppe'],
                'ort' => $demo['ort'],
                'kapazitaet' => $demo['kapazitaet'],
                'anmeldeschluss' => $demo['anmeldeschluss'],
                'sichtbar' => true,
                'kategorie' => self::DEMO_MARKER,
                'farbe' => '#3b82f6',
                'felder' => [],
                'updated_at' => '2027-01-05T10:00:00+01:00',
            ]);
            $fortbildungen++;
            $this->repo->replaceTermine($fbId, $demo['termine']);
            $termine += count($demo['termine']);
            foreach ($demo['anmeldungen'] as $anmeldung) {
                $this->repo->upsertAnmeldung([
                    'wp_anmeldung_id' => $anmeldungId++,
                    'wp_post_id' => $fbId,
                    'name' => $anmeldung['name'],
                    'email' => $anmeldung['email'],
                    'status' => $anmeldung['status'],
                    'felder' => [],
                    'notiz' => 'Synthetische Demo-Anmeldung (DC-01)',
                    'created_at' => '2027-01-06T09:00:00+01:00',
                    'updated_at' => '2027-01-06T09:00:00+01:00',
                ]);
                $anmeldungen++;
            }
        }
        return ['fortbildungen' => $fortbildungen, 'termine' => $termine, 'anmeldungen' => $anmeldungen];
    }

    /**
     * Entfernt alle Demo-Fortbildungen (Kategorie-Marker) samt ihren Terminen und
     * Anmeldungen. Idempotent; Fremddaten ohne Marker bleiben unberührt.
     *
     * @return array{deletedFortbildungen:int,deletedTermine:int,deletedAnmeldungen:int}
     */
    public function cleanup(): array {
        $deletedFortbildungen = 0;
        $deletedTermine = 0;
        $deletedAnmeldungen = 0;
        foreach ($this->repo->fortbildungen(true) as $fb) {
            if (($fb['kategorie'] ?? '') !== self::DEMO_MARKER) {
                continue; // Fremddaten niemals anfassen
            }
            $fbId = (int)$fb['id'];
            $deletedAnmeldungen += $this->repo->deleteAnmeldungenByFortbildungId($fbId);
            $deletedTermine += $this->repo->deleteTermineByFortbildungId($fbId);
            if ($this->repo->deleteFortbildungByWpId((int)$fb['wpPostId'])) {
                $deletedFortbildungen++;
            }
        }
        return [
            'deletedFortbildungen' => $deletedFortbildungen,
            'deletedTermine' => $deletedTermine,
            'deletedAnmeldungen' => $deletedAnmeldungen,
        ];
    }

    /**
     * Ausschließlich synthetische Demo-Daten. Alle Anmeldungen gehören zum
     * Demokonto flz-demo-ibf-anmeldung (reservierte Dokumentationsdomain).
     *
     * @return list<array{title:string,kurzbeschreibung:string,zielgruppe:string,ort:string,kapazitaet:int,anmeldeschluss:string,termine:list<array{datum:string,beginn:string,ende:string}>,anmeldungen:list<array{name:string,email:string,status:string}>}>
     */
    private static function demoFortbildungen(): array {
        return [
            [
                'title' => 'Demo-IBF: Einführung in die IBF-Sync-Schnittstelle',
                'kurzbeschreibung' => 'Synthetische Demo-Fortbildung: Überblick über den signierten Vertrag ibf-wp-sync-v1.',
                'zielgruppe' => 'Demo-Teilnehmende',
                'ort' => 'Demo-Raum 1',
                'kapazitaet' => 12,
                'anmeldeschluss' => '2027-06-30',
                'termine' => [
                    ['datum' => '2027-07-06', 'beginn' => '09:00', 'ende' => '12:00'],
                    ['datum' => '2027-07-07', 'beginn' => '09:00', 'ende' => '11:00'],
                ],
                'anmeldungen' => [
                    ['name' => 'Demo IBF-Teilnehmer', 'email' => 'flz-demo-ibf-anmeldung@example.org', 'status' => 'angemeldet'],
                    ['name' => 'Demo IBF-Teilnehmer', 'email' => 'flz-demo-ibf-anmeldung@example.org', 'status' => 'bestaetigt'],
                ],
            ],
            [
                'title' => 'Demo-IBF: Anmeldungen und Warteliste',
                'kurzbeschreibung' => 'Synthetische Demo-Fortbildung: Statusmodell angemeldet/bestaetigt/warteliste/abgemeldet/krank.',
                'zielgruppe' => 'Demo-Teilnehmende',
                'ort' => 'Demo-Raum 2',
                'kapazitaet' => 8,
                'anmeldeschluss' => '2027-08-31',
                'termine' => [
                    ['datum' => '2027-09-10', 'beginn' => '13:00', 'ende' => '16:30'],
                ],
                'anmeldungen' => [
                    ['name' => 'Demo IBF-Teilnehmer', 'email' => 'flz-demo-ibf-anmeldung@example.org', 'status' => 'warteliste'],
                ],
            ],
        ];
    }
}
