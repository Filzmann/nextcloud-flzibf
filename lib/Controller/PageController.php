<?php

declare(strict_types=1);

namespace OCA\Flzibf\Controller;

use OCA\Flzibf\AppInfo\Application;
use OCA\Flzibf\Service\AuthorizationService;
use OCA\Flzibf\Service\IbfSyncService;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;

final class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private IbfSyncService $ibfSync,
        private AuthorizationService $authorization,
        private TemporaryAdminAccessManager $temporaryAdminAccess,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function index(): TemplateResponse {
        $hasIbfAccess = $this->authorization->hasAnyAccess();
        $canManageAdminAccess = $this->temporaryAdminAccess->canManageGrants();
        $showMissingAdminGrant = $this->temporaryAdminAccess->currentAdminNeedsGrant() && $this->privacyAppActive();
        if (!$hasIbfAccess && !$canManageAdminAccess && !$showMissingAdminGrant) {
            return new TemplateResponse('core', '403', [], 'guest', Http::STATUS_FORBIDDEN);
        }
        $capabilities = $hasIbfAccess ? $this->authorization->capabilities() : [
            'admin' => false,
            'ibfPlanning' => false,
        ];
        return new TemplateResponse(Application::APP_ID, 'index', [
            'capabilities' => $capabilities,
            'canManageAdminAccess' => $canManageAdminAccess,
            'showMissingAdminGrant' => $showMissingAdminGrant,
            'showAdminAccessLink' => $canManageAdminAccess && $showMissingAdminGrant,
            'hasIbfAccess' => $hasIbfAccess,
            // IBF-Planung: Fortbildungen + Anmeldungen nur mit Fähigkeit ibf_planning
            'ibfFortbildungen' => $capabilities['ibfPlanning'] ? $this->ibfSync->listFortbildungen() : [],
            'ibfAnmeldungen' => $capabilities['ibfPlanning'] ? $this->ibfSync->listAnmeldungen() : [],
        ]);
    }

    /**
     * The missing-admin-grant overlay may only be shown when the privacy app
     * flz_data_protection is available with a confirmed data protection role.
     * Deny by default: a missing capability or a failing capability lookup
     * disables the overlay.
     */
    private function privacyAppActive(): bool {
        try {
            $capabilities = \OCP\Server::get('\\OC\\CapabilitiesManager')->getCapabilities();
            $dataProtection = $capabilities['flz_data_protection'] ?? null;
            return is_array($dataProtection)
                && ($dataProtection['available'] ?? false) === true
                && ($dataProtection['dpo_configured'] ?? false) === true;
        } catch (\Throwable) {
            return false;
        }
    }
}
