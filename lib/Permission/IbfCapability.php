<?php

declare(strict_types=1);

namespace OCA\Flzibf\Permission;

use OCA\Flzibf\Service\AuthorizationService;

/**
 * Kanonische Matrix-Capability-Schlüssel von Filzmann IBF. Verknüpft die
 * Runtime-Capability-Namen der AuthorizationService mit genau den Keys, die
 * der PermissionProvider in die Berechtigungsmatrix projiziert; so greifen die
 * Matrix-Zeilen wirklich im Runtime-Pfad.
 */
final class IbfCapability
{
    public const PLANNING_MANAGE = 'ibf.planning.manage';
    public const ADMIN_ACCESS_MANAGE = 'ibf.admin_access.manage';
    public const ADMIN_ACCESS_READ = 'ibf.admin_access.read';

    /** Runtime-Capability (AuthorizationService) => Matrix-Key. */
    public const RUNTIME_KEY_MAP = [
        AuthorizationService::IBF_PLANNING => self::PLANNING_MANAGE,
    ];

    private function __construct()
    {
    }
}
