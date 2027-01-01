<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) {
        interface IUser {}
    }
}

namespace {
    if (!class_exists('OC')) {
        class OC {
            public static $server;
        }
        class FlzibfFakeServer {
            public function get(string $class): \OCP\App\IAppManager {
                return new class implements \OCP\App\IAppManager {
                    public function isEnabledForUser($appId, $user = null): bool {
                        return in_array($appId, ['flz_data_protection', 'flz_permission_matrix'], true);
                    }
                    public function getAppInstalledVersions(bool $onlyEnabled = false): array { return []; }
                    public function getEnabledApps(): array { return ['flz_data_protection', 'flz_permission_matrix']; }
                };
            }
        }
        \OC::$server = new FlzibfFakeServer();
    }
}

namespace Flzibf\Tests {
    use Flzibf\Tests\Support\InMemoryDatabase;
    use InvalidArgumentException;
    use OCA\FlzDataProtection\PublicApi\V1\DataSubjectRef;
    use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
    use OCA\Flzibf\AppInfo\Application;
    use OCA\Flzibf\Capability\IbfParticipantCountsCapability;
    use OCA\Flzibf\Capability\ProductFamilyCapability;
    use OCA\Flzibf\Contract\OrganizationSnapshotSource;
    use OCA\Flzibf\Listener\StandaloneNavigationListener;
    use OCA\Flzibf\Permission\IbfPermissionProviderListener;
    use OCA\Flzibf\Privacy\IbfPersonalDataProvider;
    use OCA\Flzibf\Privacy\IbfPrivacySource;
    use OCA\Flzibf\Privacy\IbfPrivacyProviderListener;
    use OCA\Flzibf\Privacy\IbfProcessingMetadataProvider;
    use OCA\Flzibf\Privacy\IbfProcessingMetadataProviderListener;
    use OCA\Flzibf\Repository\IbfSyncRepository;
    use OCA\Flzibf\Service\AuthorizationService;
    use OCA\Flzibf\Service\OrganizationRolePolicy;
    use OCA\Flzibf\Service\RoleSettingsService;
    use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
    use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
    use OCP\AppFramework\Bootstrap\IRegistrationContext;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserSession;

    /**
     * Vertrags- und Negativtests der flzibf-Vervollständigung (WP4):
     * Capability-Provider ibf-participant-counts-v1, Autorisierung ibf_planning,
     * Privacy-Provider/Source (fail-closed, kein Fremdzugriff), Processing-Metadata,
     * TemporaryAdminAccess-Spiegelung und Bootstrap-Registrierung.
     */
    final class Z4IbfCompletionContractTest {
        private static function appRoot(): string {
            return dirname(__DIR__);
        }

        private static function source(string $relative): string {
            return (string)file_get_contents(self::appRoot() . '/' . $relative);
        }

        private static function snapshotSource(?array $snapshot): OrganizationSnapshotSource {
            return new class($snapshot) implements OrganizationSnapshotSource {
                public function __construct(private ?array $snapshot) {}
                public function snapshot(): ?array { return $this->snapshot; }
            };
        }

        private static function validSnapshot(): array {
            return [
                'contractVersion' => '1.0',
                'valid' => true,
                'roles' => [
                    'deputy_pdl' => ['roleKey' => 'deputy_pdl', 'label' => 'Stv. PDL', 'groupId' => 'flz-StvPDL'],
                    'pdl' => ['roleKey' => 'pdl', 'label' => 'PDL', 'groupId' => 'flz-PDL'],
                ],
            ];
        }

        private static function groupsStub(bool $admin, array $memberships): IGroupManager {
            return new class($admin, $memberships) implements IGroupManager {
                public function __construct(private bool $admin, private array $memberships) {}
                public function isAdmin(string $uid): bool { return $this->admin; }
                public function isInGroup(string $uid, string $gid): bool { return in_array($gid, $this->memberships, true); }
                public function get(string $gid): ?IGroup { return in_array($gid, $this->memberships, true) ? new class implements IGroup {} : null; }
            };
        }

        private static function configStub(array $values): IAppConfig {
            return new class($values) implements IAppConfig {
                public function __construct(private array $values) {}
                public function getValueInt(string $appId, string $key, int $default): int { return (int)($this->values[$key] ?? $default); }
                public function getValueString(string $appId, string $key, string $default): string { return (string)($this->values[$key] ?? $default); }
                public function setValueInt(string $appId, string $key, int $value): void {}
                public function setValueString(string $appId, string $key, string $value): void {}
            };
        }

        private static function sessionStub(?string $uid): IUserSession {
            return new class($uid) implements IUserSession {
                public function __construct(private ?string $uid) {}
                public function getUser(): ?IUser { return $this->uid === null ? null : new class($this->uid) implements IUser {
                    public function __construct(private string $uid) {}
                    public function getUID(): string { return $this->uid; }
                }; }
            };
        }

        private static function grantsStub(array $active): \OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker {
            return new class($active) implements \OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker {
                public function __construct(private array $active) {}
                public function hasActiveGrant(string $uid): bool { return in_array($uid, $this->active, true); }
            };
        }

        private static function authorization(IGroupManager $groups, IAppConfig $config, ?array $snapshot, array $grants = [], ?string $uid = 'planerin'): AuthorizationService {
            return new AuthorizationService(
                self::sessionStub($uid),
                $groups,
                $config,
                self::grantsStub($grants),
                new OrganizationRolePolicy(self::snapshotSource($snapshot), $groups),
            );
        }

        /** @return array{0:IbfSyncRepository,1:InMemoryDatabase} */
        private static function seededRepo(): array {
            $db = new InMemoryDatabase();
            $repo = new IbfSyncRepository($db, new IbfTestClock());
            $service = new \OCA\Flzibf\Service\IbfSyncService($repo, new IbfTestLogger());
            $service->createFortbildung(['title' => 'BQ 2026-09', 'kapazitaet' => 10]);
            $service->applyEvent('anmeldung.created', [
                'wp_anmeldung_id' => 9001, 'wp_post_id' => -1, 'name' => 'Anna Beispiel',
                'email' => 'anna@example.invalid', 'status' => 'angemeldet', 'updated_at' => '2027-01-01T10:00:00+00:00',
            ]);
            $service->applyEvent('anmeldung.created', [
                'wp_anmeldung_id' => 9002, 'wp_post_id' => -1, 'name' => 'Ben Beispiel',
                'email' => 'ben@example.invalid', 'status' => 'bestaetigt', 'updated_at' => '2027-01-02T10:00:00+00:00',
            ]);
            $service->applyEvent('anmeldung.created', [
                'wp_anmeldung_id' => 9003, 'wp_post_id' => -1, 'name' => 'Clara Beispiel',
                'email' => 'clara@example.invalid', 'status' => 'storniert', 'updated_at' => '2027-01-03T10:00:00+00:00',
            ]);
            return [$repo, $db];
        }

        public static function run(): void {
            // --- Capability-Provider ibf-participant-counts-v1 ---
            TestRunner::test('Z4 Capability: Payload-Form flzibf.ibf_participant_counts mit contract + counts (Aggregate only)', static function (): void {
                $cap = new IbfParticipantCountsCapability(self::seededRepo()[0]);
                $payload = $cap->getCapabilities();
                assertSame(['flzibf'], array_keys($payload));
                $inner = $payload['flzibf']['ibf_participant_counts'];
                assertSame('ibf-participant-counts-v1', $inner['contract']);
                assertSame(['BQ 2026-09' => 2], $inner['counts'], 'nur aktive Anmeldungen (storniert ausgeschlossen), gruppiert nach Titel');
                foreach ($inner['counts'] as $title => $count) {
                    assertTrue(is_string($title) && is_int($count), 'Aggregate only: string=>int');
                }
            });

            TestRunner::test('Z4 Capability: keine personenbezogenen Daten im Payload/Selekt (kein name/email in der Aggregat-Abfrage)', static function (): void {
                $src = self::source('lib/Repository/IbfSyncRepository.php');
                $method = substr($src, (int)strpos($src, 'function countActiveAnmeldungenGroupedByTitle'));
                $method = substr($method, 0, (int)strpos($method, 'public function') - 1 ?: strlen($method));
                assertTrue(!str_contains($method, 'email') && !str_contains($method, 'name'), 'Aggregat selektiert weder name noch email');
                $capSrc = self::source('lib/Capability/IbfParticipantCountsCapability.php');
                assertTrue(!str_contains($capSrc, 'email') && !str_contains($capSrc, '->name'), 'Capability-Quelltext enthält keine PB-Felder');
            });

            TestRunner::test('Z4 Capability: fail-closed — Repo-Fehler liefert leere counts (Consumer wertet 0)', static function (): void {
                $throwing = new class extends IbfSyncRepository {
                    public function __construct() {}
                    public function countActiveAnmeldungenGroupedByTitle(): array { throw new \RuntimeException('db down'); }
                };
                $payload = (new IbfParticipantCountsCapability($throwing))->getCapabilities();
                assertSame([], $payload['flzibf']['ibf_participant_counts']['counts']);
                assertSame('ibf-participant-counts-v1', $payload['flzibf']['ibf_participant_counts']['contract']);
            });

            // --- Autorisierung ibf_planning ---
            TestRunner::test('Z4 Auth: default-Mapping deputy_pdl/pdl — pdl-Mitglied darf ibf_planning', static function (): void {
                $auth = self::authorization(self::groupsStub(false, ['flz-PDL']), self::configStub([]), self::validSnapshot());
                assertTrue($auth->can(AuthorizationService::IBF_PLANNING));
                assertSame(['admin' => false, 'ibfPlanning' => true], $auth->capabilities());
            });

            TestRunner::test('Z4 Auth: deputy_pdl-Mitglied darf ibf_planning ebenfalls (default)', static function (): void {
                $auth = self::authorization(self::groupsStub(false, ['flz-StvPDL']), self::configStub([]), self::validSnapshot());
                assertTrue($auth->can(AuthorizationService::IBF_PLANNING));
            });

            TestRunner::test('Z4 Auth: fehlender Snapshot => deny (fail-closed)', static function (): void {
                $auth = self::authorization(self::groupsStub(false, ['flz-PDL', 'flz-StvPDL']), self::configStub([]), null);
                assertTrue(!$auth->can(AuthorizationService::IBF_PLANNING));
                assertTrue(!$auth->hasAnyAccess());
            });

            TestRunner::test('Z4 Auth: ungültiger Snapshot (valid=false) => deny', static function (): void {
                $snapshot = self::validSnapshot();
                $snapshot['valid'] = false;
                $auth = self::authorization(self::groupsStub(false, ['flz-PDL']), self::configStub([]), $snapshot);
                assertTrue(!$auth->can(AuthorizationService::IBF_PLANNING));
            });

            TestRunner::test('Z4 Auth: ungültiger gespeicherter Rollen-Wert => deny auch bei Gruppenmitgliedschaft', static function (): void {
                $auth = self::authorization(
                    self::groupsStub(false, ['flz-PDL']),
                    self::configStub(['permission_roles_ibf_planning' => '["bogus_role"]']),
                    self::validSnapshot(),
                );
                assertSame([], RoleSettingsService::decodeRoles('["bogus_role"]'));
                assertTrue(!$auth->can(AuthorizationService::IBF_PLANNING));
            });

            TestRunner::test('Z4 Auth: Admin nur mit aktiver app-lokaler Freigabe; ohne Grant => kein admin-Zugriff', static function (): void {
                $noGrant = self::authorization(self::groupsStub(true, []), self::configStub([]), self::validSnapshot(), [], 'admin-a');
                assertTrue(!$noGrant->isAdmin());
                assertTrue(!$noGrant->can(AuthorizationService::ADMIN));
                $withGrant = self::authorization(self::groupsStub(true, []), self::configStub([]), self::validSnapshot(), ['admin-a'], 'admin-a');
                assertTrue($withGrant->isAdmin());
                assertTrue($withGrant->can(AuthorizationService::IBF_PLANNING), 'Admin mit Grant hat auch ibf_planning');
            });

            TestRunner::test('Z4 Auth: Gast (kein Login) => deny; unbekannte Capability => deny', static function (): void {
                $auth = self::authorization(self::groupsStub(false, ['flz-PDL']), self::configStub([]), self::validSnapshot(), [], null);
                assertTrue(!$auth->can(AuthorizationService::IBF_PLANNING));
                assertTrue(!$auth->can('gibts-nicht'));
            });

            // --- Privacy-Provider + Source (Negativtests) ---
            TestRunner::test('Z4 Privacy: Descriptor-Subjecttypen genau [nextcloud-user, ibf-anmeldung]', static function (): void {
                $provider = new IbfPersonalDataProvider(new class implements IbfPrivacySource {
                    public function forSubject(string $uid, int $limit): array { return []; }
                    public function forRegistration(string $email, int $limit): array { return []; }
                });
                $descriptor = $provider->descriptor();
                assertSame('flzibf', $descriptor->appId());
                assertSame(['nextcloud-user', 'ibf-anmeldung'], $descriptor->subjectTypes());
                assertTrue($descriptor->supportsSubjectType('nextcloud-user'));
                assertTrue($descriptor->supportsSubjectType('ibf-anmeldung'));
                assertTrue(!$descriptor->supportsSubjectType('other-app-subject'));
            });

            TestRunner::test('Z4 Privacy: fremder Subject-Typ => not_applicable; Cursor => InvalidArgumentException', static function (): void {
                $provider = new IbfPersonalDataProvider(new class implements IbfPrivacySource {
                    public function forSubject(string $uid, int $limit): array { return []; }
                    public function forRegistration(string $email, int $limit): array { return []; }
                });
                $foreign = new PersonalDataRequest(new DataSubjectRef('other-app-subject', 'x'), 'de', 'test', 500, []);
                assertSame('not_applicable', $provider->collect($foreign->forProvider('flzibf', 500))->status());
                $withCursor = new PersonalDataRequest(new DataSubjectRef('ibf-anmeldung', 'a@b.invalid'), 'de', 'test', 500, ['flzibf' => 'abc']);
                assertThrows(static fn() => $provider->collect($withCursor->forProvider('flzibf', 500)), InvalidArgumentException::class);
            });

            TestRunner::test('Z4 Privacy: fremde E-Mail => leere Seite (not_applicable), eigene E-Mail => complete', static function (): void {
                [$repo, $db] = self::seededRepo();
                assertTrue($repo instanceof IbfSyncRepository);
                $source = new \OCA\Flzibf\Privacy\NextcloudIbfPrivacySource($db);
                $provider = new IbfPersonalDataProvider($source);
                $foreign = new PersonalDataRequest(new DataSubjectRef('ibf-anmeldung', 'fremd@example.invalid'), 'de', 'test', 500, []);
                assertSame('not_applicable', $provider->collect($foreign->forProvider('flzibf', 500))->status(), 'fremde E-Mail liefert keine Daten');
                $own = new PersonalDataRequest(new DataSubjectRef('ibf-anmeldung', 'ANNA@Example.INVALID'), 'de', 'test', 500, []);
                $page = $provider->collect($own->forProvider('flzibf', 500));
                assertSame('complete', $page->status(), 'E-Mail wird case-insensitive normalisiert');
                assertSame(1, count($page->entries()));
            });

            TestRunner::test('Z4 Privacy: Quelle liest NUR flzibf_* Tabellen — kein SQL-/Reflection-/Datei-/Fremdtabellen-Fallback', static function (): void {
                $src = self::source('lib/Privacy/NextcloudIbfPrivacySource.php');
                assertTrue(!str_contains($src, 'flz_bq_'), 'keine flz_bq_*-Tabelle');
                assertTrue(!str_contains($src, 'ReflectionClass') && !str_contains($src, 'ReflectionObject'), 'kein Reflection-Fallback');
                assertTrue(!str_contains($src, 'file_get_contents') && !str_contains($src, 'fopen') && !str_contains($src, 'scandir'), 'kein Datei-Fallback');
                assertTrue(!str_contains($src, '->query('), 'kein Roh-SQL-Fallback');
                foreach (['flzibf_admin_access', 'flzibf_anmeldungen', 'flzibf_fortbildungen'] as $table) {
                    assertTrue(str_contains($src, "'" . $table . "'"), 'erwartete Tabelle ' . $table . ' wird gelesen');
                }
                $fromCount = substr_count($src, '->from(');
                assertSame(3, $fromCount, 'genau drei Tabellen werden gelesen');
            });

            // --- Processing-Metadata ---
            TestRunner::test('Z4 Metadata: Katalog app_id flzibf, processing_ids [ibf_registration_sync, temporary_admin_full_access], Retention-Policy-ID beibehalten', static function (): void {
                $provider = new IbfProcessingMetadataProvider();
                assertSame('flzibf', $provider->descriptor()->appId());
                $catalog = $provider->catalog();
                assertSame('flzibf', $catalog->appId());
                assertSame(['ibf_registration_sync', 'temporary_admin_full_access'], $catalog->processingIds());
                $payload = $catalog->toArray();
                $found = false;
                foreach ($payload['processings'] as $processing) {
                    if (($processing['processing_id'] ?? '') === 'ibf_registration_sync') {
                        $found = true;
                        $json = (string)json_encode($processing, JSON_UNESCAPED_UNICODE);
                        assertTrue(str_contains($json, 'ibf_registration_after_training_plus_three_years'), 'Retention-Policy-ID beibehalten');
                    }
                }
                assertTrue($found, 'ibf_registration_sync im Katalog');
            });

            // --- TemporaryAdminAccess gespiegelt ---
            TestRunner::test('Z4 AdminAccess: eigene Tabelle flzibf_admin_access in Migration, Gruppe Datenschutzbeauftragte, max 24h (1440) in Application registriert', static function (): void {
                $migration = self::source('lib/Migration/Version000002Date202701010001.php');
                assertTrue(str_contains($migration, "'flzibf_admin_access'"), 'Migration legt flzibf_admin_access an');
                $app = self::source('lib/AppInfo/Application.php');
                assertTrue(str_contains($app, "'flzibf_admin_access'"), 'Application registriert DbTemporaryAdminAccessRepository auf flzibf_admin_access');
                assertTrue(str_contains($app, "'Datenschutzbeauftragte'"), 'Gruppe Datenschutzbeauftragte gespiegelt');
                $service = self::source('vendor/flz-shared/php/src/AdminAccess/TemporaryAdminAccessService.php');
                assertTrue(str_contains($service, 'MAX_DURATION_MINUTES = 1440'), 'max. 24 h hart kodiert');
            });

            // --- Bootstrap-Registrierung ---
            TestRunner::test('Z4 Bootstrap: register() meldet beide Capabilities, 3 Provider-Listener, Navigation-Listener und Service-Aliasse', static function (): void {
                $probe = new class implements IRegistrationContext {
                    public array $capabilities = [];
                    public array $listeners = [];
                    public array $aliases = [];
                    public array $services = [];
                    public function registerCapability(string $capability): void { $this->capabilities[] = $capability; }
                    public function registerEventListener(string $event, string $listener): void { $this->listeners[$event] = $listener; }
                    public function registerService(string $service, callable $factory): void { $this->services[] = $service; }
                    public function registerServiceAlias(string $alias, string $target): void { $this->aliases[$alias] = $target; }
                    public function get(string $service) { return null; }
                };
                (new Application())->register($probe);
                assertTrue(in_array(ProductFamilyCapability::class, $probe->capabilities, true), 'ProductFamilyCapability registriert');
                assertTrue(in_array(IbfParticipantCountsCapability::class, $probe->capabilities, true), 'IbfParticipantCountsCapability registriert');
                assertSame(StandaloneNavigationListener::class, $probe->listeners[LoadAdditionalEntriesEvent::class] ?? null);
                assertSame(IbfPrivacyProviderListener::class, $probe->listeners[RegisterPersonalDataProvidersEvent::class] ?? null);
                assertSame(IbfProcessingMetadataProviderListener::class, $probe->listeners[RegisterProcessingMetadataProvidersEvent::class] ?? null);
                assertSame(IbfPermissionProviderListener::class, $probe->listeners[RegisterPermissionProvidersEvent::class] ?? null);
            });

            // --- Permission-Provider ---
            TestRunner::test('Z4 Permission: Provider-Deskriptor appId flzibf; Regeln enthalten ibf.planning.manage und ibf.admin_access.manage', static function (): void {
                $provider = new \OCA\Flzibf\Permission\IbfPermissionProvider(new class implements \OCA\Flzibf\Permission\IbfPermissionSourceInterface {
                    public function permissionRoleGroups(): array { return ['ibf_planning' => ['flz-StvPDL', 'flz-PDL']]; }
                    public function complete(): bool { return true; }
                    public function warnings(): array { return []; }
                });
                $descriptor = $provider->descriptor();
                assertSame('flzibf', $descriptor->appId());
                $permissions = array_map(static fn($rule) => $rule->permission(), $provider->collect()->rules());
                assertTrue(in_array('ibf.planning.manage', $permissions, true), 'ibf.planning.manage vorhanden');
                assertTrue(in_array('ibf.admin_access.manage', $permissions, true), 'ibf.admin_access.manage vorhanden');
                assertTrue(in_array('ibf.admin_access.read', $permissions, true), 'ibf.admin_access.read vorhanden');
            });
        }
    }

    Z4IbfCompletionContractTest::run();
}
