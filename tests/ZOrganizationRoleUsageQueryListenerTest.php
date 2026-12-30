<?php

declare(strict_types=1);

namespace Flzibf\Tests {
    use Flzibf\Tests\Support\DemoFakeConfig;
    use Flzibf\Tests\Support\DemoFakeGroupManager;
    use OCA\Flzibf\Contract\OrganizationSnapshotSource;
    use OCA\Flzibf\Listener\OrganizationRoleUsageQueryListener;
    use OCA\Flzibf\Service\OrganizationRolePolicy;
    use OCA\Flzibf\Service\RoleSettingsService;
    use OCA\Flzibf\Vendor\Filzmann\Shared\Permission\V1\StoredRoleList;
    use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
    use OCP\EventDispatcher\Event;

    require_once __DIR__ . '/Support/DemoFakes.php';

    /**
     * OrganizationRoleUsageQueryListener: meldet flz_organization die persistiert
     * verwendeten IBF-Rollenschlüssel (Default bzw. gespeicherte Abweichung).
     */
    final class ZOrganizationRoleUsageQueryListenerTest {
        public static function run(): void {
            TestRunner::test('Listener: ohne gespeicherte Zuordnung werden die Default-Rollenschlüssel gemeldet', static function (): void {
                $listener = self::listener(new DemoFakeConfig());
                $event = new OrganizationRoleUsageQueryEvent();
                $listener->handle($event);
                assertSame(['deputy_pdl', 'pdl'], array_keys($event->usedRoleKeys()), 'Default-Rollenschlüssel müssen gemeldet werden');
                assertSame(['flzibf'], $event->usedBy('pdl'), 'Provider-App-ID muss flzibf sein');
            });

            TestRunner::test('Listener: gespeicherte Abweichung wird gemeldet', static function (): void {
                $config = new DemoFakeConfig();
                $config->setValueString('flzibf', 'permission_roles_ibf_planning', StoredRoleList::encode(['pdl']));
                $listener = self::listener($config);
                $event = new OrganizationRoleUsageQueryEvent();
                $listener->handle($event);
                assertSame(['pdl'], array_keys($event->usedRoleKeys()), 'Nur der gespeicherte Rollenschlüssel darf gemeldet werden');
            });

            TestRunner::test('Listener: fremde Events werden ignoriert', static function (): void {
                $listener = self::listener(new DemoFakeConfig());
                $listener->handle(new Event());
                assertTrue(true, 'fremdes Event darf keine Ausnahme werfen');
            });
        }

        private static function listener(DemoFakeConfig $config): OrganizationRoleUsageQueryListener {
            $source = new class implements OrganizationSnapshotSource {
                public function snapshot(): ?array { return null; }
            };
            $policy = new OrganizationRolePolicy($source, new DemoFakeGroupManager(), null);
            return new OrganizationRoleUsageQueryListener(new RoleSettingsService($config, $policy));
        }
    }

    ZOrganizationRoleUsageQueryListenerTest::run();
}
