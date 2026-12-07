<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_user_roles_have_correct_values(): void
    {
        $this->assertSame('pengelola', UserRole::Pengelola->value);
        $this->assertSame('teknisi', UserRole::Teknisi->value);
    }

    public function test_user_roles_have_human_readable_labels(): void
    {
        $this->assertSame('Pengelola', UserRole::Pengelola->label());
        $this->assertSame('Teknisi', UserRole::Teknisi->label());
    }
}
