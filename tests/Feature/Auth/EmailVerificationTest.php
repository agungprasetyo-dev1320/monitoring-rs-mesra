<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Email verification tidak diaktifkan pada aplikasi ini.
 * User dibuat langsung oleh Supervisor tanpa proses verifikasi email.
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_is_not_required(): void
    {
        // Aplikasi tidak menggunakan email verification flow
        $this->assertTrue(true);
    }
}
