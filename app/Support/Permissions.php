<?php

namespace App\Support;

use App\Enums\Role;

/**
 * Which role may do what (REQ-013). The same map applies to the API and,
 * because the interface only uses the API, to the interface (REQ-017).
 */
final class Permissions
{
    private const ALL = [Role::Admin, Role::Treasurer, Role::Board];

    private const MONEY = [Role::Admin, Role::Treasurer];

    private const ADMIN = [Role::Admin];

    /** @return array<string, list<Role>> */
    public static function map(): array
    {
        return [
            'members.view' => self::ALL,
            'members.write' => self::ALL,
            'bank.view' => self::ALL,
            'bank.write' => self::ALL,
            'families.write' => self::ALL,
            'mandates.write' => self::MONEY,
            'fee-rules.write' => self::MONEY,
            'fees.view' => self::ALL,
            'fees.write' => self::MONEY,
            'payments.write' => self::MONEY,
            'exports.run' => self::ALL,
            'imports.run' => self::ADMIN,
            'members.delete' => self::ADMIN,
            'members.data-export' => self::ADMIN,
            'accounts.manage' => self::ADMIN,
            'audit.view' => self::ADMIN,
        ];
    }

    public static function defines(string $ability): bool
    {
        return array_key_exists($ability, self::map());
    }

    public static function allows(?Role $role, string $ability): bool
    {
        return $role !== null && in_array($role, self::map()[$ability] ?? [], true);
    }

    /** @return list<string> */
    public static function abilitiesFor(?Role $role): array
    {
        return array_keys(array_filter(self::map(), fn ($roles) => in_array($role, $roles, true)));
    }
}
