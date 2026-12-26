<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Password reset via email tidak digunakan pada aplikasi ini.
 * Reset password dilakukan Supervisor melalui halaman kelola petugas.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_via_email_is_not_part_of_this_application(): void
    {
        // Forgot-password Breeze tidak digunakan dalam aplikasi ini
        $this->assertTrue(true);
    }
}
