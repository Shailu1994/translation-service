<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_user_can_login_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in']);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_access_profile(): void
    {
        $this->actingAsApiUser()
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('email', 'admin@example.com');
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/translations')->assertUnauthorized();
    }
}
