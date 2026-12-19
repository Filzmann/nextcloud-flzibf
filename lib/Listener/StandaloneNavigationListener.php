<?php

declare(strict_types=1);

namespace OCA\Flzibf\Listener;

use OCA\Flzibf\ProductFamily\ProductFamily;
use OCA\Flzibf\Vendor\Filzmann\Shared\SuiteNavigation\StandaloneNavigationListener as SuiteStandaloneNavigationListener;
use OCA\Flzibf\Vendor\Filzmann\Shared\SuiteNavigation\SuiteMenuReader;
use OCP\App\IAppManager;
use OC\CapabilitiesManager;
use OCP\EventDispatcher\IEventListener;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Dünne app-spezifische Hülle um das Kategorie-A-Modul SuiteNavigation aus
 * dem gebündelten flz_shared (Vendor-Autoloader). Die Consumer-Regel des
 * orgsuite-SuiteMenuCapability-Vertrags liegt zentral im Vendor-Modul.
 * App-lokal bleiben nur App-ID, Suite (ProductFamily::FAMILY) und der Eintrag.
 *
 * @template-implements IEventListener<LoadAdditionalEntriesEvent>
 */
final class StandaloneNavigationListener extends SuiteStandaloneNavigationListener {
    private const APP_ID = 'flzibf';
    private const ORDER = ProductFamily::ORDER;

    public function __construct(
        IUserSession $userSession,
        IAppManager $appManager,
        INavigationManager $navigation,
        ?CapabilitiesManager $capabilitiesManager,
        private IURLGenerator $url,
        private IL10N $l10n,
    ) {
        parent::__construct(
            $userSession,
            $appManager,
            $navigation,
            new SuiteMenuReader($capabilitiesManager),
            self::APP_ID,
            ProductFamily::FAMILY,
            fn (): array => [
                'id' => self::APP_ID,
                'type' => INavigationManager::TYPE_APPS,
                'app' => self::APP_ID,
                'href' => $this->url->linkToRoute('flzibf.page.index'),
                'icon' => $this->url->imagePath('flzibf', 'app.svg'),
                'name' => $this->l10n->t(ProductFamily::NAVIGATION_LABEL),
                'order' => self::ORDER,
            ],
        );
    }
}
