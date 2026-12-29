<?php

declare(strict_types=1);

namespace OCA\Flzibf\Service;

use OCA\Flzibf\AppInfo\Application;
use OCA\Flzibf\Contract\OrganizationSnapshotSource;
use OCA\Flzibf\Vendor\Filzmann\Shared\Organization\V1\OrganizationSnapshotClient;
use OCP\App\IAppManager;
use Psr\Log\LoggerInterface;

/**
 * Dünner app-lokaler Delegat für den fail-closed Consumer des öffentlichen
 * flz_organization-V1-Vertrags; die Logik liegt zentral in
 * OrganizationSnapshotClient (Kategorie A). Fehlende App/Klasse/ungültiger
 * Snapshot => null (deny by default).
 */
final class UnifiedOrganizationSnapshotSource implements OrganizationSnapshotSource
{
    public function __construct(
        private readonly IAppManager $apps,
        private readonly ?LoggerInterface $logger = null,
    )
    {
    }

    public function snapshot(): ?array
    {
        return (new OrganizationSnapshotClient($this->apps, $this->logger, Application::APP_ID))->snapshot();
    }
}
