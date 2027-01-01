<?php

declare(strict_types=1);

namespace OCA\Flzibf\AppInfo;

use OCA\Flzibf\Listener\SuiteViewListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;
use OCA\Flzibf\Capability\IbfParticipantCountsCapability;
use OCA\Flzibf\Capability\ProductFamilyCapability;
use OCA\Flzibf\Contract\OrganizationSnapshotSource;
use OCA\Flzibf\Listener\DemoContentStateChangedListener;
use OCA\Flzibf\Listener\OrganizationRoleUsageQueryListener;
use OCA\Flzibf\Listener\StandaloneNavigationListener;
use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
use OCA\Flzibf\Permission\IbfPermissionProviderListener;
use OCA\Flzibf\Permission\IbfPermissionSourceInterface;
use OCA\Flzibf\Permission\NextcloudIbfPermissionSource;
use OCA\Flzibf\Privacy\IbfPrivacyProviderListener;
use OCA\Flzibf\Privacy\IbfPrivacySource;
use OCA\Flzibf\Privacy\IbfProcessingMetadataProviderListener;
use OCA\Flzibf\Privacy\NextcloudIbfPrivacySource;
use OCA\Flzibf\Service\UnifiedOrganizationSnapshotSource;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\DbTemporaryAdminAccessRepository;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\GroupTemporaryAdminAccessManagerPolicy;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessService;
use OCA\Flzibf\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\App\IAppManager;
use OC\CapabilitiesManager;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Lock\ILockingProvider;
use OCP\IGroupManager;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use Throwable;

final class Application extends App implements IBootstrap
{
    public const APP_ID = 'flzibf';

    public function __construct(array $urlParams = [])
    {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewListener::class);
        $context->registerCapability(ProductFamilyCapability::class);
        $context->registerCapability(IbfParticipantCountsCapability::class);
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);

        // Gemeinsamer Demo-Content-Vertrag V1 (DC-01): zentraler Aktiv-/Deaktivierungs-Status wird app-eigen abgebildet.
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);

        // Nur registrieren, wenn die Event-Klassen existieren (Provider-Apps fehlen = Standalone-Zustand)
                // App-Praesenz statt class_exists auf die Fremdklasse: ein frueher class_exists-
        // Aufruf (App-Boot-Reihenfolge) wuerde den Autoload-Fehlschlag im Composer-Loader
        // cachen und die Event-Klasse des Providers fuer den ganzen Prozess unladbar machen.
        $appManager = \OC::$server->get(\OCP\App\IAppManager::class);
if ($appManager->isEnabledForUser('flz_data_protection'))
        {
            $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, IbfPrivacyProviderListener::class);
        }

        if ($appManager->isEnabledForUser('flz_data_protection'))
        {
            $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, IbfProcessingMetadataProviderListener::class);
        }

        if ($appManager->isEnabledForUser('flz_permission_matrix'))
        {
            $context->registerEventListener(RegisterPermissionProvidersEvent::class, IbfPermissionProviderListener::class);
        }

        // Unbedingt registrieren (kein class_exists-Guard): Beim App-Boot ist der flz_organization-
        // Autoloader je nach Ladereihenfolge noch nicht aktiv, ein Guard würde den Listener
        // dauerhaft verlieren. Standalone (flz_organization fehlt) schadet die Registrierung
        // nicht — das Event wird dann nie dispatcht, der Listener prüft per instanceof.
        $context->registerEventListener(OrganizationRoleUsageQueryEvent::class, OrganizationRoleUsageQueryListener::class);

        $context->registerServiceAlias(OrganizationSnapshotSource::class, UnifiedOrganizationSnapshotSource::class);
        $context->registerServiceAlias(IbfPrivacySource::class, NextcloudIbfPrivacySource::class);
        $context->registerServiceAlias(IbfPermissionSourceInterface::class, NextcloudIbfPermissionSource::class);
        // App-lokaler Admin-Vollzugriff (ADR 0004) kommt aus dem Kategorie-A-Bundle;
        // Tabelle und Manager-Gruppe bleiben app-lokal konfiguriert.
        $context->registerService(DbTemporaryAdminAccessRepository::class, static fn($c): DbTemporaryAdminAccessRepository => new DbTemporaryAdminAccessRepository($c->get(IDBConnection::class), 'flzibf_admin_access', $c->get(ILockingProvider::class)));
        $context->registerServiceAlias(TemporaryAdminAccessRepositoryInterface::class, DbTemporaryAdminAccessRepository::class);
        $context->registerService(GroupTemporaryAdminAccessManagerPolicy::class, static fn($c): GroupTemporaryAdminAccessManagerPolicy => new GroupTemporaryAdminAccessManagerPolicy($c->get(IGroupManager::class), 'Datenschutzbeauftragte'));
        $context->registerServiceAlias(TemporaryAdminAccessManagerPolicy::class, GroupTemporaryAdminAccessManagerPolicy::class);
        $context->registerServiceAlias(TemporaryAdminAccessChecker::class, TemporaryAdminAccessService::class);
        $context->registerServiceAlias(TemporaryAdminAccessManager::class, TemporaryAdminAccessService::class);
        // Standalone-Navigation konsumiert das zentrale SuiteNavigation-Modul aus
        // dem Vendor-Bundle; der orgsuite-SuiteMenuCapability-Vertrag wird
        // ausschließlich über den DI-registrierten CapabilitiesManager gelesen.
        $context->registerService(StandaloneNavigationListener::class, static function ($c): StandaloneNavigationListener {
            try {
                $capabilities = $c->get(CapabilitiesManager::class);
            } catch (Throwable) {
                $capabilities = null;
            }
            return new StandaloneNavigationListener(
                $c->get(IUserSession::class),
                $c->get(IAppManager::class),
                $c->get(INavigationManager::class),
                $capabilities,
                $c->get(IURLGenerator::class),
                $c->get(IL10N::class),
            );
        });
    }

    public function boot(IBootContext $context): void
    {
    }
}
