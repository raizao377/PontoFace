<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TokenAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_an_expiring_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'colaborador@pontoface.test',
            'password' => 'senha-segura',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'senha-segura',
            'device_name' => 'teste',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'expires_at',
                'user' => ['id', 'name', 'email'],
            ]);

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_returns_422_for_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'colaborador@pontoface.test',
            'password' => 'senha-segura',
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'senha-incorreta',
            'device_name' => 'teste',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_authenticated_user_can_read_their_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('teste');

        $this->withToken($token->plainTextToken)
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token->plainTextToken)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_expired_token_cannot_access_the_profile(): void
    {
        config()->set('sanctum.expiration', 30);

        $user = User::factory()->create();
        $token = $user->createToken('teste');

        $this->travel(31)->minutes();

        $this->withToken($token->plainTextToken)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }
}
