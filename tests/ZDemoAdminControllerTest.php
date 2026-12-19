<?php

declare(strict_types=1);

namespace Flzibf\Tests {
    use Flzibf\Tests\Support\DemoFakeClock;
    use Flzibf\Tests\Support\DemoFakeConfig;
    use Flzibf\Tests\Support\DemoFakeGroupManager;
    use Flzibf\Tests\Support\DemoFakeUserManager;
    
    
    
    use Flzibf\Tests\Support\InMemoryDatabase;
    use OCA\Flzibf\Controller\DemoAdminController;
    use OCA\Flzibf\Repository\IbfSyncRepository;
    use OCA\Flzibf\Service\IbfDemoDataService;
    use OCA\Flzibf\Service\IbfDemoPackService;
    use OCA\Flzibf\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IRequest;
    use Psr\Log\LoggerInterface;

    require_once __DIR__ . '/Support/DemoFakes.php';

    /**
     * DemoAdminController (DC-01): serverseitiger Admin-Check + CSRF-geschützte
     * Route; deny by default — ohne confirmed===true (400) und für Nicht-Admins
     * (403) darf keine Mutation stattfinden.
     */
    final class ZDemoAdminControllerTest {
        public static function run(): void {
            TestRunner::test('Demo-Admin-Controller: Nicht-Admin erhält 403 für install und cleanup ohne Mutation', static function (): void {
                [$controller, $pack] = self::fixture(false);
                foreach (['install', 'cleanup'] as $action) {
                    $response = $controller->{$action}(true);
                    assertSame(403, $response->status, $action . ' muss 403 liefern');
                }
                assertTrue(!$pack->isActive(), 'keine Mutation durch Nicht-Admin');
            });

            TestRunner::test('Demo-Admin-Controller: Admin ohne confirmed===true erhält 400 ohne Mutation', static function (): void {
                [$controller, $pack] = self::fixture(true);
                foreach ([false, null, 'true', 1, 'yes', []] as $confirmed) {
                    $response = $controller->install($confirmed);
                    assertSame(400, $response->status, 'confirmed=' . var_export($confirmed, true) . ' muss 400 liefern');
                    $response = $controller->cleanup($confirmed);
                    assertSame(400, $response->status);
                }
                assertTrue(!$pack->isActive(), 'keine Mutation ohne echte Bestätigung');
            });

            TestRunner::test('Demo-Admin-Controller: Admin mit confirmed===true installiert bzw. räumt auf (200)', static function (): void {
                [$controller, $pack] = self::fixture(true);
                $install = $controller->install(true);
                assertSame(200, $install->status);
                assertTrue(isset($install->data['result']['fortbildungen']), 'install liefert fachliches Ergebnis');
                assertTrue($pack->isActive());
                $cleanup = $controller->cleanup(true);
                assertSame(200, $cleanup->status);
                assertTrue(isset($cleanup->data['result']['deletedUsers']), 'cleanup liefert fachliches Ergebnis');
                assertTrue(!$pack->isActive());
            });

            TestRunner::test('Demo-Admin-Controller: Exception im Pack wird als 500 geloggt, kein Stacktrace in der Antwort', static function (): void {
                [$controller, , $logger] = self::fixture(true, true);
                $response = $controller->install(true);
                assertSame(500, $response->status);
                assertTrue(isset($response->data['error']));
                assertTrue(!str_contains($response->data['error'], 'SQL'), 'keine interne Information in der Fehlermeldung');
                assertSame(1, count($logger->errors), 'Fehler wurde serverseitig geloggt');
            });
        }

        /** @return array{0:DemoAdminController,1:IbfDemoPackService,2:DemoControllerLogger} */
        private static function fixture(bool $admin, bool $throwOnCall = false): array {
            $request = new class implements IRequest {};
            $session = new FrameworkSession(new FrameworkUser('admin-test'));
            $groups = new FrameworkGroups($admin);
            $users = new DemoFakeUserManager();
            $groupManager = new DemoFakeGroupManager();
            $config = new DemoFakeConfig();
            $accounts = new DemoAccountProvisioningService($users, $groupManager, $config);
            $repo = new IbfSyncRepository(new InMemoryDatabase(), new DemoFakeClock());
            $demoData = new ThrowingDemoDataService($repo, $throwOnCall);
            $pack = new IbfDemoPackService($accounts, $demoData, $config);
            $logger = new DemoControllerLogger();
            return [new DemoAdminController($request, $session, $groups, $pack, $logger), $pack, $logger];
        }
    }

    final class DemoControllerLogger implements LoggerInterface {
        /** @var list<array<string,mixed>> */
        public array $errors = [];
        public function warning(string $message, array $context = []): void {}
        public function error(string $message, array $context = []): void {
            $this->errors[] = ['message' => $message, 'context' => $context];
        }
    }

    /** Test-Double für die app-eigenen Demo-Daten: echt persistierend, optional fehlerhaft. */
    final class ThrowingDemoDataService extends IbfDemoDataService {
        public function __construct(IbfSyncRepository $repo, private bool $throwOnCall) {
            parent::__construct($repo);
        }
        public function install(): array {
            if ($this->throwOnCall) throw new \RuntimeException('SQL password=synthetic-secret');
            return parent::install();
        }
    }

    ZDemoAdminControllerTest::run();
}
