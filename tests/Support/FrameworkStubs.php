<?php

declare(strict_types=1);

// Minimale Nextcloud-/PSR-Test-Stubs und Framework-Fakes, damit die app-lokalen
// Klassen ohne Nextcloud-Laufzeitumgebung testbar sind. Alles ge,sizeof_exists-guarded,
// damit parallel geladene Testdateien (z. B. IbfSyncContractTest.php) nicht kollidieren.

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface {
            public function warning(string $message, array $context = []): void;
            public function error(string $message, array $context = []): void;
        }
    }
}

namespace OCP {
    if (!interface_exists(IRequest::class)) {
        interface IRequest {
        }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
    if (!interface_exists(IUserSession::class)) {
        interface IUserSession { public function getUser(): ?IUser; }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {}
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function isAdmin(string $uid): bool;
            public function isInGroup(string $uid, string $gid): bool;
            public function get(string $gid): ?IGroup;
        }
    }
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueInt(string $appId, string $key, int $default): int;
            public function getValueString(string $appId, string $key, string $default): string;
            public function setValueInt(string $appId, string $key, int $value): void;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
}

namespace OCP\AppFramework {
    if (!class_exists(App::class)) {
        class App {
            public function __construct(public string $appId, public array $urlParams = []) {
            }
        }
    }

    if (!class_exists(Controller::class)) {
        class Controller {
            public function __construct(public string $appId, public \OCP\IRequest $request) {
            }
        }
    }

    if (!class_exists(Http::class)) {
        class Http { public const STATUS_BAD_REQUEST = 400; public const STATUS_FORBIDDEN = 403; public const STATUS_INTERNAL_SERVER_ERROR = 500; public const STATUS_CREATED = 201; public const STATUS_OK = 200; public const STATUS_CONFLICT = 409; }
    }
}

namespace OCP\AppFramework\Http {
    if (!class_exists(JSONResponse::class)) {
        class JSONResponse {
            public function __construct(public array $data, public int $status = 200) {
            }
        }
    }
}

namespace OCP\AppFramework\Http\Attribute {
    if (!class_exists(NoCSRFRequired::class)) {
        #[\Attribute(\Attribute::TARGET_METHOD)]
        class NoCSRFRequired {
        }
    }
    if (!class_exists(PublicPage::class)) {
        #[\Attribute(\Attribute::TARGET_METHOD)]
        class PublicPage {
        }
    }
}

namespace OCP\AppFramework\Bootstrap {
    if (!interface_exists(IBootstrap::class)) {
        interface IBootstrap {
            public function register(IRegistrationContext $context): void;
            public function boot(IBootContext $context): void;
        }
    }
    if (!interface_exists(IRegistrationContext::class)) {
        interface IRegistrationContext {
            public function registerCapability(string $capability): void;
            public function registerEventListener(string $event, string $listener): void;
            public function registerService(string $service, callable $factory): void;
            public function registerServiceAlias(string $alias, string $target): void;
            public function get(string $service);
        }
    }
    if (!interface_exists(IBootContext::class)) {
        interface IBootContext {
            public function get(string $service);
        }
    }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {
            public function __construct() {
            }
        }
    }
    if (!interface_exists(IEventListener::class)) {
        interface IEventListener {
            public function handle(Event $event): void;
        }
    }
}

namespace OCP\Navigation\Events {
    if (!class_exists(LoadAdditionalEntriesEvent::class)) {
        class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {
        }
    }
}

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager {
            public function isEnabledForUser($appId, $user = null): bool;
            public function getAppInstalledVersions(bool $onlyEnabled = false): array;
            public function getEnabledApps(): array;
        }
    }
}

namespace OCP\Capabilities {
    if (!interface_exists(ICapability::class)) {
        interface ICapability {
            public function getCapabilities(): array;
        }
    }
}

namespace OCP {
    if (!interface_exists(IL10N::class)) {
        interface IL10N { public function t(string $text, array $parameters = []): string; }
    }
    if (!interface_exists(IURLGenerator::class)) {
        interface IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string; public function imagePath(string $appName, string $file): string; }
    }
    if (!interface_exists(INavigationManager::class)) {
        interface INavigationManager { public const TYPE_APPS = 'link'; public function add(callable $entry): void; }
    }
    if (!class_exists(Server::class)) {
        class Server {
            public static function get(string $class) { return null; }
        }
    }
}

namespace OCP\Lock {
    if (!interface_exists(ILockingProvider::class)) {
        interface ILockingProvider {}
    }
}

namespace OC {
    if (!class_exists(CapabilitiesManager::class)) {
        class CapabilitiesManager {
            /** @return array<string, mixed> */
            public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
        }
    }
}

namespace Flzibf\Tests {
    use OCA\Flzibf\Service\AuthorizationService;
    use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserSession;

    final class FrameworkUser implements IUser {
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
    }

    final class FrameworkSession implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    }

    final class FrameworkGroups implements IGroupManager {
        public function __construct(private bool $admin = true) {}
        public function isAdmin(string $uid): bool { return $this->admin; }
        public function isInGroup(string $uid, string $gid): bool { return false; }
        public function get(string $gid): ?IGroup { return null; }
    }

    final class FrameworkConfig implements IAppConfig {
        public function getValueInt(string $appId, string $key, int $default): int { return $default; }
        public function getValueString(string $appId, string $key, string $default): string { return $default; }
        public function setValueInt(string $appId, string $key, int $value): void {}
        public function setValueString(string $appId, string $key, string $value): void {}
    }

    final class FrameworkGrants implements TemporaryAdminAccessChecker {
        public function __construct(private array $active = ['admin-a']) {}
        public function hasActiveGrant(string $uid): bool { return in_array($uid, $this->active, true); }
    }

    function adminAuthorization(): AuthorizationService {
        return new AuthorizationService(
            new FrameworkSession(new FrameworkUser('admin-a')),
            new FrameworkGroups(),
            new FrameworkConfig(),
            new FrameworkGrants(),
        );
    }
}
