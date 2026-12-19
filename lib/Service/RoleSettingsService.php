<?php

declare(strict_types=1);

namespace OCA\Flzibf\Service;

use DomainException;
use JsonException;
use OCA\Flzibf\AppInfo\Application;
use OCP\IAppConfig;

/**
 * AppConfig-basierte Rollenzuordnung der einzigen fachlichen IBF-Fähigkeit
 * ibf_planning (Config-Key permission_roles_ibf_planning, Default
 * ["deputy_pdl","pdl"]). decodeRoles liefert bei ungültigem gespeichertem
 * Wert [] — damit bleibt die Fähigkeit deny (fail-closed).
 */
final class RoleSettingsService {
    public const CONFIG_KEYS = [
        AuthorizationService::IBF_PLANNING => 'permission_roles_ibf_planning',
    ];

    public const DEFAULT_ROLES = ['deputy_pdl', 'pdl'];

    public function __construct(
        private IAppConfig $config,
        private OrganizationRolePolicy $organizationRoles,
    ) {}

    /** @return array{ibfPlanningRoles:list<string>} */
    public function current(): array {
        return ['ibfPlanningRoles' => $this->rolesForCapability(AuthorizationService::IBF_PLANNING)];
    }

    /** @return list<string> */
    public function rolesForCapability(string $capability): array {
        if (!isset(self::CONFIG_KEYS[$capability])) {
            return [];
        }
        return self::decodeRoles($this->config->getValueString(
            Application::APP_ID,
            self::CONFIG_KEYS[$capability],
            self::defaultStoredRoles(),
        ));
    }

    /** @return array{available:bool,complete:bool,message:string,options:list<array{roleKey:string,label:string,groupId:string,exists:bool}>} */
    public function selection(): array {
        $state = $this->organizationRoles->state();
        $complete = $state['available'];
        $stored = $this->config->getValueString(
            Application::APP_ID,
            self::CONFIG_KEYS[AuthorizationService::IBF_PLANNING],
            self::defaultStoredRoles(),
        );
        if (!self::isValidStoredRoles($stored)) {
            $complete = false;
            $state['message'] = 'Die gespeicherte IBF-Berechtigungszuordnung ist ungültig. Die Berechtigung bleibt deaktiviert.';
        } elseif ($complete) {
            foreach ($this->rolesForCapability(AuthorizationService::IBF_PLANNING) as $roleKey) {
                if ($this->organizationRoles->groupIdForRole($roleKey) === null) {
                    $complete = false;
                    break;
                }
            }
            if (!$complete && $state['message'] === '') {
                $state['message'] = 'Mindestens eine zugewiesene Organigrammrolle besitzt derzeit keine vorhandene Nextcloud-Gruppe. Die Berechtigung bleibt deaktiviert.';
            }
        }
        return [...$state, 'complete' => $complete];
    }

    /** @return array<string,list<string>> capability => Gruppen-IDs */
    public function effectiveGroups(): array {
        $result = [];
        foreach (array_keys(self::CONFIG_KEYS) as $capability) {
            $groups = [];
            foreach ($this->rolesForCapability($capability) as $roleKey) {
                $groupId = $this->organizationRoles->groupIdForRole($roleKey);
                if ($groupId !== null) {
                    $groups[$groupId] = true;
                }
            }
            $result[$capability] = array_keys($groups);
        }
        return $result;
    }

    /** @param list<string> $roles @return list<string> */
    public function update(array $roles): array {
        $validated = $this->validateRoles($roles);
        $this->config->setValueString(
            Application::APP_ID,
            self::CONFIG_KEYS[AuthorizationService::IBF_PLANNING],
            self::encodeRoles($validated),
        );
        return $this->current();
    }

    /** @return list<string> */
    private function validateRoles(array $roles): array {
        $validated = [];
        foreach ($roles as $roleKey) {
            if (!is_string($roleKey)) {
                throw new DomainException('IBF-Berechtigungen dürfen nur Organigrammrollen enthalten.');
            }
            $roleKey = trim($roleKey);
            if ($roleKey === '' || !in_array($roleKey, OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS, true)) {
                throw new DomainException('Eine IBF-Berechtigung enthält eine unbekannte Organigrammrolle.');
            }
            if (!$this->organizationRoles->isSelectableRole($roleKey)) {
                throw new DomainException('Die gewählte Organigrammrolle besitzt derzeit keine vorhandene Nextcloud-Gruppe.');
            }
            $validated[$roleKey] = true;
        }
        $result = array_keys($validated);
        usort($result, static fn(string $left, string $right): int => array_search($left, OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS, true) <=> array_search($right, OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS, true));
        return $result;
    }

    /** @return list<string> */
    public static function decodeRoles(string $stored): array {
        try {
            $decoded = json_decode($stored, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }
        if (!is_array($decoded) || !array_is_list($decoded)) {
            return [];
        }
        $roles = [];
        foreach ($decoded as $roleKey) {
            if (!is_string($roleKey) || !in_array($roleKey, OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS, true)) {
                return [];
            }
            $roles[$roleKey] = true;
        }
        $result = array_keys($roles);
        usort($result, static fn(string $left, string $right): int => array_search($left, OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS, true) <=> array_search($right, OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS, true));
        return $result;
    }

    public static function defaultStoredRoles(): string {
        return self::encodeRoles(self::DEFAULT_ROLES);
    }

    private static function isValidStoredRoles(string $stored): bool {
        try {
            $decoded = json_decode($stored, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return false;
        }
        if (!is_array($decoded) || !array_is_list($decoded)) {
            return false;
        }
        foreach ($decoded as $roleKey) {
            if (!is_string($roleKey) || !in_array($roleKey, OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS, true)) {
                return false;
            }
        }
        return true;
    }

    /** @param list<string> $roles */
    private static function encodeRoles(array $roles): string {
        return json_encode(array_values($roles), JSON_THROW_ON_ERROR);
    }
}
