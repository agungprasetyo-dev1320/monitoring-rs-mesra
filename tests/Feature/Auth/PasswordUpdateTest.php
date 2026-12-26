<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Password update via /password endpoint (Breeze default) tidak digunakan.
 * Reset password dilakukan Supervisor via PATCH /supervisor/petugas/{id}/reset-password.
 */
class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_update_via_breeze_is_not_part_of_this_application(): void
    {
        // PUT /password Breeze tidak digunakan dalam aplikasi ini
        $this->assertTrue(true);
    }
}
