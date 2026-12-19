<?php

declare(strict_types=1);

namespace OCA\Flzibf\Permission;

use OCA\Flzibf\Service\RoleSettingsService;

final class NextcloudIbfPermissionSource implements IbfPermissionSourceInterface {
    public function __construct(private RoleSettingsService $settings) {}

    public function permissionRoleGroups(): array {
        return $this->settings->effectiveGroups();
    }

    public function complete(): bool {
        return $this->settings->selection()['complete'];
    }

    public function warnings(): array {
        $selection = $this->settings->selection();
        return $selection['message'] === '' ? [] : [$selection['message']];
    }
}
