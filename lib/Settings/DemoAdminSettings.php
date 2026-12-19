<?php

declare(strict_types=1);

namespace OCA\Flzibf\Settings;

use OCA\Flzibf\AppInfo\Application;
use OCA\Flzibf\Service\IbfDemoPackService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;

/**
 * Admin-Oberfläche des Demo-Contents (DC-01): Statusanzeige plus Install-/
 * Cleanup-Aktionen, die serverseitig über DemoAdminController geprüft werden.
 */
final class DemoAdminSettings implements ISettings
{
    public function __construct(
        private IbfDemoPackService $demoPack,
        private IURLGenerator $url,
    )
    {
    }

    public function getForm(): TemplateResponse
    {
        return new TemplateResponse(Application::APP_ID, 'partials/admin/demo', [
            'demoActive' => $this->demoPack->isActive(),
            'demo_install_url' => $this->url->linkToRoute(Application::APP_ID . '.demo_admin.install'),
            'demo_cleanup_url' => $this->url->linkToRoute(Application::APP_ID . '.demo_admin.cleanup'),
        ]);
    }

    public function getSection(): string
    {
        return Application::APP_ID;
    }

    public function getPriority(): int
    {
        return 10;
    }
}
