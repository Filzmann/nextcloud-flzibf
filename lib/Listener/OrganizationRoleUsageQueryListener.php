<?php

declare(strict_types=1);

namespace OCA\Flzibf\Listener;

use OCA\Flzibf\Service\RoleSettingsService;
use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Meldet flz_organization, welche Organisations-Rollenschlüssel die IBF-App-Logik
 * persistiert verwendet (AppConfig-Rechtezuordnung der Fähigkeit ibf_planning).
 * Standalone-Zustand: Provider-Klasse fehlt -> es wird nichts gemeldet.
 *
 * @template-implements IEventListener<OrganizationRoleUsageQueryEvent>
 */
final class OrganizationRoleUsageQueryListener implements IEventListener {
    public function __construct(private RoleSettingsService $roles) {}

    public function handle(Event $event): void {
        if (!$event instanceof OrganizationRoleUsageQueryEvent) return;
        // Literal statt Application::APP_ID: so bleibt der Listener ohne NC-Framework testbar.
        $event->provideUsedRoleKeys('flzibf', $this->roles->allUsedRoleKeys());
    }
}
