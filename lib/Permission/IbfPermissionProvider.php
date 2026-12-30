<?php

declare(strict_types=1);

namespace OCA\Flzibf\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;
use OCA\Flzibf\Service\AuthorizationService;

final class IbfPermissionProvider implements PermissionProvider {
    private const CAPABILITIES = [
        AuthorizationService::IBF_PLANNING => [IbfCapability::PLANNING_MANAGE, 'IBF-Fortbildungen planen', 'Fortbildungsstammdaten, Terminblöcke und Anmeldungen verwalten'],
    ];

    public function __construct(private IbfPermissionSourceInterface $source) {}

    public function descriptor(): PermissionProviderDescriptor {
        return new PermissionProviderDescriptor('flzibf', 'Filzmann IBF', '1.0', ['permissions']);
    }

    public function collect(): PermissionProviderResult {
        $rules = [];
        $temporaryAdmin = PermissionCondition::all([
            PermissionCondition::nextcloudAdmin(),
            PermissionCondition::temporaryAppAdminGrant(),
        ]);
        foreach (self::CAPABILITIES as [$permission, $label, $detail]) {
            $rules[] = $this->rule($permission, $label, $detail, 'all', $temporaryAdmin);
        }
        $rules[] = $this->rule(
            IbfCapability::ADMIN_ACCESS_MANAGE,
            'Admin-Vollzugriff verwalten',
            'Freigaben ausschließlich für aktuelle native Administrationskonten erteilen oder widerrufen',
            'all',
            PermissionCondition::group('Datenschutzbeauftragte'),
            'flzibf:TemporaryAdminAccessService',
        );
        $rules[] = $this->rule(
            IbfCapability::ADMIN_ACCESS_READ,
            'Admin-Vollzugriff-Historie lesen',
            'Historie der Admin-Vollzugriffe lesen',
            'all',
            PermissionCondition::group('Datenschutzbeauftragte'),
            'flzibf:TemporaryAdminAccessService',
        );

        foreach ($this->source->permissionRoleGroups() as $capability => $groupIds) {
            if (!isset(self::CAPABILITIES[$capability])) {
                continue;
            }
            [$permission, $label, $detail] = self::CAPABILITIES[$capability];
            foreach ($groupIds as $groupId) {
                $groupId = trim((string)$groupId);
                if ($groupId !== '') {
                    $rules[] = $this->rule($permission, $label, $detail, 'all', PermissionCondition::group($groupId));
                }
            }
        }

        return new PermissionProviderResult($rules, $this->source->complete(), $this->source->warnings());
    }

    private function rule(
        string $permission,
        string $label,
        string $detail,
        string $scope,
        PermissionCondition $condition,
        string $source = 'flzibf:AuthorizationService',
    ): PermissionRule {
        return new PermissionRule(
            'IBF-Funktion',
            $label,
            $detail,
            $permission,
            $label,
            'allow',
            $scope,
            $condition,
            $source,
            'high',
        );
    }
}
