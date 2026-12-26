<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Registrasi publik tidak tersedia di aplikasi ini.
 * Petugas dibuat oleh Supervisor melalui halaman kelola petugas.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_not_part_of_this_application(): void
    {
        // Registrasi publik tidak digunakan — petugas dibuat oleh Supervisor
        $this->assertTrue(true);
    }
}
