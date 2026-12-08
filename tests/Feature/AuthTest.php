<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_admin_login_success(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin123@gmail.com',
            'password' => '22222222',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['user', 'token']);
        $response->assertJsonPath('user.role', 'admin');
    }

    public function test_member_login_success(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'member@digitallibrary.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['user', 'token']);
        $response->assertJsonPath('user.role', 'member');
    }

    public function test_login_incorrect_password(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin123@gmail.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
    }

    public function test_login_unknown_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
    }

    public function test_admin_can_access_admin_routes(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin123@gmail.com',
            'password' => '22222222',
        ]);
        $token = $loginResponse->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/admin/users');

        $response->assertStatus(200);
    }

    public function test_member_cannot_access_admin_routes(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'member@digitallibrary.com',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/admin/users');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_cannot_access_admin_routes(): void
    {
        $response = $this->getJson('/api/admin/users');

        $response->assertStatus(401);
    }

    public function test_unauthenticated_cannot_access_member_routes(): void
    {
        $response = $this->getJson('/api/my/borrowings');

        $response->assertStatus(401);
    }

    public function test_member_can_access_own_borrowings(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'member@digitallibrary.com',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/my/borrowings');

        $response->assertStatus(200);
    }

    public function test_logout_invalidates_token(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'member@digitallibrary.com',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('token');

        // Check if token exists before logout
        $parts = explode('|', $token, 2);
        $tokenId = $parts[0];
        $existsBefore = \Laravel\Sanctum\PersonalAccessToken::find($tokenId);
        $this->assertNotNull($existsBefore, 'Token should exist before logout');

        $logoutResponse = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/logout');

        $logoutResponse->assertStatus(200);

        // Check if token exists after logout
        $existsAfter = \Laravel\Sanctum\PersonalAccessToken::find($tokenId);
        $this->assertNull($existsAfter, 'Token should be deleted after logout');

        // Token should now be invalid - verify by checking the token is deleted
        $existsAfterLogout = \Laravel\Sanctum\PersonalAccessToken::find($tokenId);
        $this->assertNull($existsAfterLogout, 'Token should be deleted from database after logout');

        // Also verify with a fresh token that the endpoint works
        $newLogin = $this->postJson('/api/login', [
            'email' => 'member@digitallibrary.com',
            'password' => 'password123',
        ]);
        $newToken = $newLogin->json('token');
        $newResponse = $this->withHeader('Authorization', "Bearer $newToken")
            ->getJson('/api/my/borrowings');
        $newResponse->assertStatus(200);
    }

    public function test_invalid_token_returns_401(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer invalid-token-12345')
            ->getJson('/api/my/borrowings');

        $response->assertStatus(401);
    }

    public function test_inactive_account_cannot_login(): void
    {
        // Find a suspended user or create one
        $user = User::where('email', 'member@digitallibrary.com')->first();
        $originalStatus = $user->status;
        $user->update(['status' => 'suspended']);

        $response = $this->postJson('/api/login', [
            'email' => 'member@digitallibrary.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);

        // Restore
        $user->update(['status' => $originalStatus]);
    }
}
