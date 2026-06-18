<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\TranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TranslationSeeder::class);
    }

    protected function actingAsApiUser(?User $user = null): self
    {
        $user ??= User::query()->where('email', 'admin@example.com')->firstOrFail();
        $token = JWTAuth::fromUser($user);
        $this->withHeader('Authorization', 'Bearer '.$token);

        return $this;
    }
}
