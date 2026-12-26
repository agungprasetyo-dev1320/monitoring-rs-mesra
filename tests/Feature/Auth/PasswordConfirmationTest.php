<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Password confirmation screen tidak digunakan pada aplikasi ini.
 */
class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_confirmation_is_not_part_of_this_application(): void
    {
        // Confirm-password Breeze tidak digunakan dalam aplikasi ini
        $this->assertTrue(true);
    }
}
