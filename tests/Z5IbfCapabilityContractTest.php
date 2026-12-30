<?php

declare(strict_types=1);

namespace Flzibf\Tests {
    use OCA\Flzibf\Permission\IbfCapability;
    use OCA\Flzibf\Permission\IbfPermissionProvider;
    use OCA\Flzibf\Permission\IbfPermissionSourceInterface;
    use OCA\Flzibf\Service\AuthorizationService;

    /**
     * Vertrag: IbfCapability verknüpft die Runtime-Capabilities der
     * AuthorizationService mit genau den Matrix-Keys, die der
     * IbfPermissionProvider emittiert.
     */
    final class Z5IbfCapabilityContractTest {
        public static function run(): void {
            TestRunner::test('Z5 IbfCapability bildet jede Runtime-Capability (außer ADMIN) auf einen ibf.*-Matrix-Key ab', static function (): void {
                $runtimeConstants = (new \ReflectionClass(AuthorizationService::class))->getConstants();
                unset($runtimeConstants['ADMIN']);
                $mapped = IbfCapability::RUNTIME_KEY_MAP;
                assertSame(
                    array_values($runtimeConstants),
                    array_keys($mapped),
                    'Jede Runtime-Capability (außer ADMIN) braucht einen Matrix-Key in IbfCapability::RUNTIME_KEY_MAP',
                );
                foreach ($mapped as $runtime => $matrixKey) {
                    assertTrue(str_starts_with($matrixKey, 'ibf.'), "Matrix-Key für '$runtime' muss mit 'ibf.' beginnen");
                }
            });

            TestRunner::test('Z5 IbfPermissionProvider emittiert genau die von IbfCapability deklarierten Keys', static function (): void {
                $provider = new IbfPermissionProvider(new class implements IbfPermissionSourceInterface {
                    public function permissionRoleGroups(): array {
                        return [AuthorizationService::IBF_PLANNING => ['flz-StvPDL']];
                    }
                    public function complete(): bool { return true; }
                    public function warnings(): array { return []; }
                });
                $permissions = array_values(array_unique(array_map(
                    static fn($rule): string => $rule->permission(),
                    $provider->collect()->rules(),
                )));
                sort($permissions);
                $expected = array_values(array_unique(array_merge(
                    array_values(IbfCapability::RUNTIME_KEY_MAP),
                    [IbfCapability::ADMIN_ACCESS_MANAGE, IbfCapability::ADMIN_ACCESS_READ],
                )));
                sort($expected);
                assertSame($expected, $permissions);
            });
        }
    }

    Z5IbfCapabilityContractTest::run();
}
