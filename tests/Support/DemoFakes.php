<?php

declare(strict_types=1);

// Gemeinsame Fakes für die Demo-Content-Tests (DC-01): In-Memory-UserManager/
// GroupManager/AppConfig gegen die echte DemoAccountProvisioningService aus dem
// Vendor-Bundle. Guarded, damit parallele Testdateien nicht kollidieren.

namespace OCP {
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager {
            public function userExists(string $uid): bool;
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
}

namespace Flzibf\Tests\Support {
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;
    use OCP\AppFramework\Utility\ITimeFactory;

    final class DemoFakeUser implements IUser {
        public bool $deleted = false;
        public string $displayName = '';
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return $password !== ''; }
        public function setDisplayName(string $displayName): void { $this->displayName = $displayName; }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class DemoFakeUserManager implements IUserManager {
        /** @var array<string,DemoFakeUser> */
        public array $users = [];
        public function userExists(string $uid): bool { return $this->get($uid) !== null; }
        public function get(string $userId): ?IUser {
            $user = $this->users[$userId] ?? null;
            return $user?->deleted ? null : $user;
        }
        public function createUser(string $uid, string $password): ?IUser {
            return $this->users[$uid] = new DemoFakeUser($uid);
        }
    }

    final class DemoFakeGroup implements IGroup {
        /** @var list<string> */
        public array $members = [];
        public bool $deleted = false;
        public function __construct(private string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void {
            if (!in_array($user->getUID(), $this->members, true)) $this->members[] = $user->getUID();
        }
        public function removeUser(IUser $user): void {
            $this->members = array_values(array_filter($this->members, static fn(string $uid): bool => $uid !== $user->getUID()));
        }
        public function inGroup(IUser $user): bool { return in_array($user->getUID(), $this->members, true); }
        /** @return list<IUser> */
        public function getUsers(): array {
            return array_map(static fn(string $uid): IUser => new DemoFakeUser($uid), $this->members);
        }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class DemoFakeGroupManager implements IGroupManager {
        /** @var array<string,DemoFakeGroup> */
        public array $groups = [];
        public function isAdmin(string $uid): bool { return false; }
        public function isInGroup(string $uid, string $gid): bool {
            $group = $this->groups[$gid] ?? null;
            return $group !== null && in_array($uid, $group->members, true);
        }
        public function get(string $gid): ?IGroup {
            $group = $this->groups[$gid] ?? null;
            return $group?->deleted ? null : $group;
        }
        public function createGroup(string $gid): ?IGroup {
            return $this->groups[$gid] = new DemoFakeGroup($gid);
        }
    }

    final class DemoFakeConfig implements IAppConfig {
        /** @var array<string,array<string,mixed>> */
        public array $values = [];
        public function getValueInt(string $appId, string $key, int $default): int {
            return (int)($this->values[$appId][$key] ?? $default);
        }
        public function getValueString(string $appId, string $key, string $default): string {
            return (string)($this->values[$appId][$key] ?? $default);
        }
        public function setValueInt(string $appId, string $key, int $value): void { $this->values[$appId][$key] = $value; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
        public function getValueBool(string $appId, string $key, bool $default = false): bool {
            return (bool)($this->values[$appId][$key] ?? $default);
        }
        public function setValueBool(string $appId, string $key, bool $value): void { $this->values[$appId][$key] = $value; }
        public function deleteKey(string $appId, string $key): void { unset($this->values[$appId][$key]); }
    }

    final class DemoFakeClock implements ITimeFactory {
        public function getTime(): int { return 1786200000; }
        public function now(): \DateTimeImmutable { return new \DateTimeImmutable('@' . $this->getTime()); }
    }
}
