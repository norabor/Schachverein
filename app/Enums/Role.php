<?php

namespace App\Enums;

/**
 * Officer roles (REQ-013). Permissions are checked in code, so a fixed enum
 * is enough and no roles table is needed.
 */
enum Role: string
{
    case Administrator = 'administrator';
    case Treasurer = 'treasurer';
    case BoardMember = 'board_member';

    /** Full IBAN, BIC, bank name and account holder (REQ-006, REQ-016). */
    public function canSeeBankDetails(): bool
    {
        return $this !== self::BoardMember;
    }

    /** Officer accounts, the member import and the audit log (REQ-013, REQ-015). */
    public function canAdminister(): bool
    {
        return $this === self::Administrator;
    }

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::Treasurer => 'Treasurer',
            self::BoardMember => 'Board member',
        };
    }
}
