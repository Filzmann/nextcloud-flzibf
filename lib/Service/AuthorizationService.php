<?php

declare(strict_types=1);

namespace OCA\Flzibf\Service;

use OCA\Flzibf\AppInfo\Application;
use OCA\Flzibf\Exception\AccessDeniedException;
use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUserSession;

/**
 * Deny-by-default-Autorisierung der IBF-App. Einzige fachliche Fähigkeit:
 * ibf_planning (default-mapped auf die semantischen Organigrammrollen
 * deputy_pdl/pdl aus dem flz_organization-V1-Snapshot; fehlender oder
 * ungültiger Snapshot => deny). Admin-Capability nur mit aktiver app-lokaler
 * Adminfreigabe (ADR 0004, Tabelle flzibf_admin_access, max. 24 h).
 */
final class AuthorizationService {
    public const ADMIN = 'admin';
    public const IBF_PLANNING = 'ibf_planning';

    public function __construct(
        private IUserSession $session,
        private IGroupManager $groups,
        private IAppConfig $config,
        private ?TemporaryAdminAccessChecker $temporaryAdminAccess = null,
        private ?OrganizationRolePolicy $organizationRoles = null,
    ) {}

    public function actorUid(): string {
        $uid = trim((string)$this->session->getUser()?->getUID());
        if ($uid === '') {
            throw new AccessDeniedException();
        }
        return $uid;
    }

    public function isAdmin(): bool {
        try {
            $uid = $this->actorUid();
            return $this->groups->isAdmin($uid)
                && ($this->temporaryAdminAccess?->hasActiveGrant($uid) ?? false);
        } catch (AccessDeniedException) {
            return false;
        }
    }

    public function can(string $capability): bool {
        if ($capability === self::ADMIN) {
            return $this->isAdmin();
        }
        if ($capability !== self::IBF_PLANNING) {
            return false;
        }
        try {
            $uid = $this->actorUid();
        } catch (AccessDeniedException) {
            return false;
        }
        if ($this->groups->isAdmin($uid) && ($this->temporaryAdminAccess?->hasActiveGrant($uid) ?? false)) {
            return true;
        }
        if ($this->organizationRoles === null) {
            return false;
        }
        $roles = RoleSettingsService::decodeRoles($this->config->getValueString(
            Application::APP_ID,
            RoleSettingsService::CONFIG_KEYS[$capability],
            RoleSettingsService::defaultStoredRoles(),
        ));
        foreach ($roles as $roleKey) {
            $groupId = $this->organizationRoles->groupIdForRole($roleKey);
            if ($groupId !== null && $this->groups->isInGroup($uid, $groupId)) {
                return true;
            }
        }
        return false;
    }

    public function hasAnyAccess(): bool {
        return $this->isAdmin() || $this->can(self::IBF_PLANNING);
    }

    /** @return array{admin:bool,ibfPlanning:bool} */
    public function capabilities(): array {
        return [
            'admin' => $this->isAdmin(),
            'ibfPlanning' => $this->can(self::IBF_PLANNING),
        ];
    }

    public function requireAnyAccess(): void {
        if (!$this->hasAnyAccess()) {
            throw new AccessDeniedException();
        }
    }

    public function requireAdmin(): void {
        if (!$this->isAdmin()) {
            throw new AccessDeniedException();
        }
    }

    public function requirePlanning(): void {
        if (!$this->can(self::IBF_PLANNING)) {
            throw new AccessDeniedException();
        }
    }

    public function requireCapability(string $capability): void {
        if (!$this->can($capability)) {
            throw new AccessDeniedException();
        }
    }

    public function execute(?string $capability, callable $callback): mixed {
        if ($capability === null) {
            $this->requireAnyAccess();
        } else {
            $this->requireCapability($capability);
        }
        return $callback();
    }
}
