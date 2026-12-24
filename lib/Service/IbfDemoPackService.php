<?php

declare(strict_types=1);

namespace OCA\Flzibf\Service;

use OCA\Flzibf\AppInfo\Application;
use OCA\Flzibf\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\Flzibf\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert den synthetischen IBF-Demo-Datensatz (Fortbildungen,
 * Terminblöcke, Anmeldungen mit Demo-Marker) zusammen mit dem Demokonto
 * flz-demo-ibf-anmeldung und räumt beides vollständig wieder auf.
 * Vertrag: Bestehende fremde Konten und schreibgeschützte Gruppen werden vom
 * Provisioning-Preflight vor jeder Änderung abgewiesen.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf
 * app-eigene Daten und die über die gemeinsame Suite-Demokonto-Registry
 * registrierten Demokonten; setActive() setzt nur den app-eigenen AppConfig-Status.
 */
final class IbfDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flzibf-demo';
    public const DEMO_UID = 'flz-demo-ibf-anmeldung';
    // Reale Rollengruppe statt Demo-Gruppe, damit sie produktiv weiterverwendet wird.
    public const DEMO_GROUP = 'Stab-HR';
    private const ACTIVE_KEY = 'demo_content_active';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private IbfDemoDataService $demoData,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /**
     * @return array{accounts:array<string,mixed>,fortbildungen:int,termine:int,anmeldungen:int}
     */
    public function install(): array {
        $accounts = $this->accounts->provision(self::PACK_ID, [
            [
                'uid' => self::DEMO_UID,
                'displayName' => 'Demo IBF-Anmeldung',
                'groups' => [self::DEMO_GROUP],
            ],
        ]);
        $data = $this->demoData->install();
        $this->setActive(true);
        return ['accounts' => $accounts] + $data;
    }

    /**
     * Entfernt die app-eigenen Demo-Daten und ruft das Cleanup der registrierten
     * Demokonten/Demo-Gruppen des Packs auf. Idempotent; Fremddaten werden weder
     * hier noch im Provisioning-Service angefasst.
     *
     * @return array{deletedFortbildungen:int,deletedTermine:int,deletedAnmeldungen:int,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $data = $this->demoData->cleanup();
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return $data + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }
}
