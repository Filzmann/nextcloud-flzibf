<?php

declare(strict_types=1);

namespace OCA\Flzibf\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\Flzibf\Service\AuthorizationService;
use OCA\Flzibf\Service\OrganizationRolePolicy;
use OCA\Flzibf\Service\RoleSettingsService;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (BPM-RIGHT-CHANGE).
 *
 * Native Ablage: die Liste der Organigrammrollen für die IBF-Planung
 * (permission_roles_ibf_planning in AppConfig). grant/revoke bildet die
 * gewählte Gruppe über OrganizationRolePolicy auf die Rolle ab und schreibt
 * ausschließlich diese native Liste. Unbekannte Gruppen ohne Organigrammrolle
 * werden abgelehnt.
 */
final class IbfPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    private const PERMISSION_KEY = 'ibf.planning.manage';

    public function __construct(
        private RoleSettingsService $settings,
        private OrganizationRolePolicy $organizationRoles,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('flzibf', 'Filzmann IBF', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'flzibf';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === 'flzibf' && $permission === self::PERMISSION_KEY;
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $this->assertPermission($permission);
        $role = $this->roleForGroup($group);
        $before = $this->settings->rolesForCapability(AuthorizationService::IBF_PLANNING);
        if (!in_array($role, $before, true))
        {
            $this->settings->update([...$before, $role]);
        }
        $after = $this->settings->rolesForCapability(AuthorizationService::IBF_PLANNING);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $this->assertPermission($permission);
        $role = $this->roleForGroup($group);
        $before = $this->settings->rolesForCapability(AuthorizationService::IBF_PLANNING);
        $remaining = array_values(array_filter($before, static fn(string $r): bool => $r !== $role));
        if (count($remaining) !== count($before))
        {
            $this->settings->update($remaining);
        }
        $after = $this->settings->rolesForCapability(AuthorizationService::IBF_PLANNING);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    private function assertPermission(string $permission): void
    {
        if ($permission !== self::PERMISSION_KEY)
        {
            throw new InvalidArgumentException('Unbekannter IBF-Permission-Key.');
        }
    }

    private function roleForGroup(string $group): string
    {
        foreach (OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS as $roleKey)
        {
            if ($this->organizationRoles->groupIdForRole($roleKey) === $group)
            {
                return $roleKey;
            }
        }
        throw new InvalidArgumentException('Die Gruppe ist keiner zuweisbaren Organigrammrolle zugeordnet.');
    }

    /** @param list<string> $roles */
    private function encode(array $roles): string
    {
        return (string)json_encode(array_values($roles), JSON_UNESCAPED_UNICODE);
    }
}
