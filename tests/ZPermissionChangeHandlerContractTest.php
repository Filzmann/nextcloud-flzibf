<?php

declare(strict_types=1);

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
            public function contractVersion(): string { return $this->contractVersion; }
            public function capabilities(): array { return $this->capabilities; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
            public function handlers(): array { return $this->registered; }
        }
    }
}

namespace Flzibf\Tests {
    use OCA\Flzibf\Contract\OrganizationSnapshotSource;
    use OCA\Flzibf\Permission\IbfPermissionChangeHandler;
    use OCA\Flzibf\Permission\IbfPermissionChangeHandlerListener;
    use OCA\Flzibf\Service\AuthorizationService;
    use OCA\Flzibf\Service\OrganizationRolePolicy;
    use OCA\Flzibf\Service\RoleSettingsService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCP\EventDispatcher\Event;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;

    final class ZPchConfig implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return (string)($this->values[$key] ?? $default); }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
        public function getValueInt(string $appId, string $key, int $default): int { return $default; }
        public function setValueInt(string $appId, string $key, int $value): void {}
    }
    final class ZPchGroup implements IGroup {
        public function __construct(private string $gid) {}
        public function getGID(): string { return $this->gid; }
    }
    final class ZPchGroups implements IGroupManager {
        public function groupExists(string $gid): bool { return $this->get($gid) !== null; }
        public function get(string $gid): ?IGroup {
            return in_array($gid, ['PDL-Gruppe', 'stv-PDL-Gruppe'], true) ? new ZPchGroup($gid) : null;
        }
        public function isAdmin(string $uid): bool { return false; }
        public function isInGroup(string $uid, string $gid): bool { return false; }
    }

    final class ZPermissionChangeHandlerContractTest {
        public static function register(): void {
            TestRunner::test('IBF PermissionChangeHandler: grant/revoke schreibt native Rollenliste', static function (): void {
                $config = new ZPchConfig();
                $source = new class implements OrganizationSnapshotSource {
                    public function snapshot(): ?array {
                        return ['contractVersion' => '1.0', 'valid' => true, 'roles' => [
                            'pdl' => ['groupId' => 'PDL-Gruppe', 'label' => 'PDL'],
                            'deputy_pdl' => ['groupId' => 'stv-PDL-Gruppe', 'label' => 'stv. PDL'],
                        ], 'areas' => []];
                    }
                };
                $groups = new ZPchGroups();
                $orgRoles = new OrganizationRolePolicy($source, $groups);
                $handler = new IbfPermissionChangeHandler(new RoleSettingsService($config, $orgRoles), $orgRoles);

                assertSame('flzibf', $handler->descriptor()->appId());
                assertSame(['right-change'], $handler->descriptor()->capabilities());
                assertTrue($handler->supports('x', 'y', 'flzibf'));
                assertTrue(!($handler->supports('x', 'y', 'flzbqplanung')));
                assertTrue($handler->supportsDetailed('t', 'o', 'ibf.planning.manage', 'flzibf'));
                assertTrue(!($handler->supportsDetailed('t', 'o', 'bq.planning.manage', 'flzibf')));

                // grant: PDL-Gruppe hängt pdl an Default [deputy_pdl, pdl]? Default ist bereits beides -> No-Op-Test mit stv
                $result = $handler->grantDetailed('t', 'o', 'ibf.planning.manage', 'flzibf', 'PDL-Gruppe');
                assertSame(['before' => '["deputy_pdl","pdl"]', 'after' => '["deputy_pdl","pdl"]'], $result);
                $config->values[RoleSettingsService::CONFIG_KEYS[AuthorizationService::IBF_PLANNING]] = '["deputy_pdl"]';
                $result = $handler->grantDetailed('t', 'o', 'ibf.planning.manage', 'flzibf', 'PDL-Gruppe');
                assertSame('["deputy_pdl"]', $result['before']);
                assertSame('["deputy_pdl","pdl"]', $result['after']);
                assertSame(['deputy_pdl', 'pdl'], json_decode($config->values[RoleSettingsService::CONFIG_KEYS[AuthorizationService::IBF_PLANNING]], true));

                // revoke entfernt pdl wieder
                $result = $handler->revokeDetailed('t', 'o', 'ibf.planning.manage', 'flzibf', 'PDL-Gruppe');
                assertSame('["deputy_pdl","pdl"]', $result['before']);
                assertSame('["deputy_pdl"]', $result['after']);

                // unbekannte Gruppe abgelehnt ohne Schreibwirkung
                $config->values = [];
                assertThrows(static fn() => $handler->grantDetailed('t', 'o', 'ibf.planning.manage', 'flzibf', 'Unbekannt'), \InvalidArgumentException::class);
                assertSame([], $config->values);

                // Basis-grant ohne Permission-Key abgelehnt
                assertThrows(static fn() => $handler->grant('o', 'flzibf', 'PDL-Gruppe'), \DomainException::class);

                // Listener registriert am Event
                $event = new RegisterPermissionChangeHandlersEvent();
                $listener = new IbfPermissionChangeHandlerListener($handler);
                $listener->handle($event);
                assertTrue(isset($event->handlers()['flzibf']));
                $listener->handle(new Event());
                assertSame(1, count($event->handlers()));
            });
        }
    }

    ZPermissionChangeHandlerContractTest::register();
}
