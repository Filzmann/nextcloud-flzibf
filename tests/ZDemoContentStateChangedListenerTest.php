<?php

declare(strict_types=1);

namespace Flzibf\Tests {
    use Flzibf\Tests\Support\DemoFakeClock;
    use Flzibf\Tests\Support\DemoFakeConfig;
    use Flzibf\Tests\Support\DemoFakeGroupManager;
    use Flzibf\Tests\Support\DemoFakeUserManager;
    use Flzibf\Tests\Support\InMemoryDatabase;
    use OCA\Flzibf\Listener\DemoContentStateChangedListener;
    use OCA\Flzibf\Repository\IbfSyncRepository;
    use OCA\Flzibf\Service\IbfDemoDataService;
    use OCA\Flzibf\Service\IbfDemoPackService;
    use OCA\Flzibf\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCA\Flzibf\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\EventDispatcher\Event;

    require_once __DIR__ . '/Support/DemoFakes.php';

    /**
     * DemoContentStateChangedListener (DC-01): Das zentrale Event wird 1:1 auf den
     * app-eigenen AppConfig-Status abgebildet; fremde Events werden ignoriert.
     */
    final class ZDemoContentStateChangedListenerTest {
        public static function run(): void {
            TestRunner::test('Listener: DemoContentStateChangedEvent active=true aktiviert den app-eigenen Status', static function (): void {
                $pack = self::pack();
                $listener = new DemoContentStateChangedListener($pack);
                $listener->handle(new DemoContentStateChangedEvent(true));
                assertTrue($pack->isActive(), 'setActive(true) muss 1:1 durchgereicht werden');
            });

            TestRunner::test('Listener: DemoContentStateChangedEvent active=false deaktiviert den app-eigenen Status', static function (): void {
                $pack = self::pack();
                $pack->setActive(true);
                $listener = new DemoContentStateChangedListener($pack);
                $listener->handle(new DemoContentStateChangedEvent(false));
                assertTrue(!$pack->isActive(), 'setActive(false) muss 1:1 durchgereicht werden');
            });

            TestRunner::test('Listener: fremde Events werden ignoriert', static function (): void {
                $pack = self::pack();
                $listener = new DemoContentStateChangedListener($pack);
                $listener->handle(new Event());
                assertTrue(!$pack->isActive(), 'fremdes Event darf den Status nicht ändern');
            });
        }

        private static function pack(): IbfDemoPackService {
            $config = new DemoFakeConfig();
            $accounts = new DemoAccountProvisioningService(new DemoFakeUserManager(), new DemoFakeGroupManager(), $config);
            $repo = new IbfSyncRepository(new InMemoryDatabase(), new DemoFakeClock());
            return new IbfDemoPackService($accounts, new IbfDemoDataService($repo), $config);
        }
    }

    ZDemoContentStateChangedListenerTest::run();
}
