<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profil');

        $response->assertOk();
    }

    public function test_unauthenticated_user_cannot_access_profil(): void
    {
        $response = $this->get('/profil');

        $response->assertRedirect(route('login'));
    }
}
