<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_only_administrator_and_treasurer_can_see_bank_details(): void
    {
        $this->assertTrue(Role::Administrator->canSeeBankDetails());
        $this->assertTrue(Role::Treasurer->canSeeBankDetails());
        $this->assertFalse(Role::BoardMember->canSeeBankDetails());
    }
}
