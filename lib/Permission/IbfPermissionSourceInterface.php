<?php

declare(strict_types=1);

namespace OCA\Flzibf\Permission;

interface IbfPermissionSourceInterface {
    /** @return array<string,list<string>> capability => Gruppen-IDs */
    public function permissionRoleGroups(): array;

    public function complete(): bool;

    /** @return list<string> */
    public function warnings(): array;
}
