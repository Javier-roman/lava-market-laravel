<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnumerationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function login_with_nonexistent_email_returns_same_status_as_wrong_password(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'password' => bcrypt('correct-password')]);

        $responseNonexistent = $this->postJson(route('login'), [
            'email'    => 'doesnotexist@example.com',
            'password' => 'anything',
        ]);

        $responseWrongPass = $this->postJson(route('login'), [
            'email'    => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertEquals($responseNonexistent->status(), $responseWrongPass->status());
    }

    /** @test */
    public function forgot_password_with_nonexistent_email_returns_200(): void
    {
        $response = $this->postJson(route('password.email'), [
            'email' => 'notexist@example.com',
        ]);

        // Must not return 404 — would reveal email doesn't exist
        $this->assertNotEquals(404, $response->status());
        $this->assertContains($response->status(), [200, 302, 422]);
    }

    /** @test */
    public function forgot_password_with_existing_email_returns_same_status(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $responseNonexistent = $this->postJson(route('password.email'), ['email' => 'no@no.com']);
        $responseExisting    = $this->postJson(route('password.email'), ['email' => $user->email]);

        $this->assertEquals($responseNonexistent->status(), $responseExisting->status());
    }

    /** @test */
    public function register_with_duplicate_email_returns_validation_error_without_leaking_data(): void
    {
        $user = User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson(route('register'), [
            'name'                  => 'New User',
            'email'                 => 'taken@example.com',
            'password'              => 'Str0ng!Pass#99',
            'password_confirmation' => 'Str0ng!Pass#99',
        ]);

        $response->assertStatus(422);
        // Laravel's default "has already been taken" is acceptable
        // Just ensure the user's data (like their name or ID) is not leaked
        $response->assertJsonMissing(['id' => $user->id]);
    }
}
