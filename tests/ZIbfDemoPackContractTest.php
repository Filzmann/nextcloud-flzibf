<?php

declare(strict_types=1);

namespace Flzibf\Tests {
    use Flzibf\Tests\Support\DemoFakeClock;
    use Flzibf\Tests\Support\DemoFakeConfig;
    use Flzibf\Tests\Support\DemoFakeGroupManager;
    use Flzibf\Tests\Support\DemoFakeUserManager;
    use Flzibf\Tests\Support\InMemoryDatabase;
    use OCA\Flzibf\Repository\IbfSyncRepository;
    use OCA\Flzibf\Service\IbfDemoDataService;
    use OCA\Flzibf\Service\IbfDemoPackService;
    use OCA\Flzibf\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\Flzibf\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;

    require_once __DIR__ . '/Support/DemoFakes.php';

    /**
     * Demo-Content-Vertrag V1 (DC-01) für flzibf: Das Pack installiert ausschließlich
     * synthetische Demo-IBF-Daten (Fortbildungen/Termine/Anmeldungen mit Demo-Marker)
     * plus ein Demokonto über die gemeinsame Suite-Registry und räumt beides
     * idempotent wieder auf, ohne Fremddaten anzufassen.
     */
    final class ZIbfDemoPackContractTest {
        public static function run(): void {
            TestRunner::test('Demo-Pack: implementiert DemoContentPackInterface, packId flzibf-demo, initial inaktiv', static function (): void {
                [$pack] = self::fixture();
                assertTrue($pack instanceof DemoContentPackInterface, 'Pack muss den flz_shared-Vertrag V1 implementieren');
                assertSame('flzibf-demo', $pack->packId());
                assertTrue(!$pack->isActive(), 'Vor install() darf der Pack nicht aktiv sein');
            });

            TestRunner::test('Demo-Pack: install() legt synthetische IBF-Daten + Demokonto an und aktiviert den Status', static function (): void {
                [$pack, $users, $groups, $repo] = self::fixture();
                $result = $pack->install();
                assertSame(1, $result['accounts']['createdUsers'], 'genau ein Demokonto neu angelegt');
                assertSame(0, $result['accounts']['createdGroups'], 'Gruppen werden nicht mehr automatisch angelegt');
                assertSame(['Stab-HR'], $result['accounts']['proposedGroups'] ?? [], 'Die reale Rollengruppe Stab-HR muss als Neuanlage-Vorschlag gemeldet werden');
                assertTrue($users->userExists('flz-demo-ibf-anmeldung'), 'Demokonto flz-demo-ibf-anmeldung fehlt');
                assertTrue(!isset($groups->groups['Stab-HR']), 'Die Gruppe darf nicht automatisch angelegt werden');
                assertSame(2, $result['fortbildungen'], 'zwei synthetische Demo-Fortbildungen');
                assertSame(3, $result['termine'], 'drei synthetische Demo-Termine');
                assertSame(3, $result['anmeldungen'], 'drei synthetische Demo-Anmeldungen');
                assertTrue($pack->isActive(), 'install() muss den app-eigenen Status aktiv setzen');
                // Demo-Daten liegen tatsächlich in den app-eigenen Tabellen
                $demo = array_values(array_filter($repo->fortbildungen(true), static fn(array $fb): bool => ($fb['kategorie'] ?? '') === IbfDemoDataService::DEMO_MARKER));
                assertSame(2, count($demo), 'Demo-Fortbildungen sind am Marker in flzibf_fortbildungen erkennbar');
                foreach ($demo as $fb) {
                    assertSame(1, count($repo->termine((int)$fb['id'])) > 0 ? 1 : 0);
                }
            });

            TestRunner::test('Demo-Pack: install() ist idempotent (kein Duplikat bei erneutem Lauf)', static function (): void {
                [$pack, , , $repo] = self::fixture();
                $pack->install();
                $again = $pack->install();
                assertSame(0, $again['fortbildungen'], 'erneutes install() legt keine weiteren Fortbildungen an');
                assertSame(0, $again['anmeldungen'], 'erneutes install() legt keine weiteren Anmeldungen an');
                assertSame(1, $again['accounts']['reusedUsers'], 'bestehendes Demokonto wird wiederverwendet, nicht dupliziert');
                $demo = array_values(array_filter($repo->fortbildungen(true), static fn(array $fb): bool => ($fb['kategorie'] ?? '') === IbfDemoDataService::DEMO_MARKER));
                assertSame(2, count($demo));
            });

            TestRunner::test('Demo-Pack: cleanup() entfernt app-eigene Demo-Daten + Demokonto und deaktiviert den Status', static function (): void {
                [$pack, $users, $groups, $repo] = self::fixture();
                $pack->install();
                $result = $pack->cleanup();
                assertSame(2, $result['deletedFortbildungen']);
                assertSame(3, $result['deletedAnmeldungen']);
                assertSame(3, $result['deletedTermine']);
                assertSame(1, $result['deletedUsers'], 'Demokonto wird über Suite-Registry-Cleanup entfernt');
                assertSame(0, $result['deletedGroups'], 'nie angelegte Gruppen werden nicht gelöscht');
                assertTrue(!$pack->isActive(), 'cleanup() deaktiviert den app-eigenen Status');
                assertTrue(!$users->userExists('flz-demo-ibf-anmeldung'), 'Demokonto ist gelöscht');
                assertTrue(!isset($groups->groups['Stab-HR']), 'Die reale Rollengruppe darf nicht existieren (nie automatisch angelegt)');
                $demo = array_filter($repo->fortbildungen(true), static fn(array $fb): bool => ($fb['kategorie'] ?? '') === IbfDemoDataService::DEMO_MARKER);
                assertSame(0, count($demo), 'keine Demo-Fortbildungen mehr vorhanden');
                assertSame(0, count($repo->anmeldungen()), 'keine Demo-Anmeldungen mehr vorhanden');
            });

            TestRunner::test('Demo-Pack: cleanup() ist idempotent und Fremddaten bleiben unberührt', static function (): void {
                [$pack, $users, , $repo] = self::fixture();
                // Fremddaten: eine "echte" Fortbildung + Anmeldung ohne Demo-Marker
                $foreignFbId = $repo->upsertFortbildung([
                    'wp_post_id' => 424242,
                    'title' => 'Echte Fortbildung',
                    'kapazitaet' => 10,
                    'kategorie' => 'Pflege',
                    'updated_at' => '2027-01-05T10:00:00+01:00',
                ]);
                $repo->upsertAnmeldung([
                    'wp_anmeldung_id' => 990001,
                    'wp_post_id' => $foreignFbId,
                    'name' => 'Echte Person',
                    'email' => 'person@example.org',
                    'status' => 'angemeldet',
                    'updated_at' => '2027-01-05T10:00:00+01:00',
                ]);
                $foreignUser = $users->createUser('echter-nutzer', 'x');

                $pack->install();
                $first = $pack->cleanup();
                $second = $pack->cleanup();
                assertSame(0, $second['deletedFortbildungen'], 'erneutes cleanup() löscht nichts mehr');
                assertSame(0, $second['deletedUsers'], 'erneutes cleanup() löscht keine Konten mehr');

                $foreign = $repo->findFortbildungByWpId(424242);
                assertTrue($foreign !== null, 'Fremde Fortbildung darf nicht gelöscht werden');
                assertSame('Echte Fortbildung', $foreign['title']);
                assertTrue($repo->findAnmeldungByWpId(990001) !== null, 'Fremde Anmeldung darf nicht gelöscht werden');
                assertTrue($users->userExists('echter-nutzer'), 'Fremdes Konto darf nicht gelöscht werden');
                assertTrue(!$users->userExists('flz-demo-ibf-anmeldung'), 'Demokonto ist entfernt');
            });

            TestRunner::test('Demo-Pack: setActive() schreibt nur den app-eigenen AppConfig-Status demo_content_active', static function (): void {
                [$pack, , , , $config] = self::fixture();
                $pack->setActive(true);
                assertTrue($config->getValueBool('flzibf', 'demo_content_active', false), 'eigener Status gesetzt');
                assertSame(1, count($config->values['flzibf'] ?? []), 'nur der eigene AppConfig-Schlüssel der eigenen App wird geschrieben');
                $pack->setActive(false);
                assertTrue(!$pack->isActive());
            });
        }

        /** @return array{0:IbfDemoPackService,1:DemoFakeUserManager,2:DemoFakeGroupManager,3:IbfSyncRepository,4:DemoFakeConfig} */
        private static function fixture(): array {
            $users = new DemoFakeUserManager();
            $groups = new DemoFakeGroupManager();
            $config = new DemoFakeConfig();
            $accounts = new DemoAccountProvisioningService($users, $groups, $config);
            $repo = new IbfSyncRepository(new InMemoryDatabase(), new DemoFakeClock());
            $demoData = new IbfDemoDataService($repo);
            $pack = new IbfDemoPackService($accounts, $demoData, $config);
            return [$pack, $users, $groups, $repo, $config];
        }
    }

    ZIbfDemoPackContractTest::run();
}
