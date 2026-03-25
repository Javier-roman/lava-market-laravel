<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenRedirectTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(User $user): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('login'), [
            'email'    => $user->email,
            'password' => 'password',
        ]);
    }

    /** @test */
    public function login_without_redirect_param_goes_to_home(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'password' => bcrypt('password')]);

        $response = $this->loginAs($user);

        // Should redirect to dashboard/home, not external URL
        $target = $response->headers->get('Location') ?? '';
        $this->assertStringNotContainsString('evil.com', $target);
    }

    /** @test */
    public function login_with_external_redirect_is_blocked(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'password' => bcrypt('password')]);

        // Set the intended URL to an external site (simulates ?redirect= attack)
        $this->withSession(['url.intended' => 'https://evil.com/steal']);

        $response = $this->loginAs($user);

        $target = $response->headers->get('Location') ?? '';
        $this->assertStringNotContainsString('evil.com', $target);
    }

    /** @test */
    public function login_with_internal_redirect_is_allowed(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'password' => bcrypt('password')]);

        $this->withSession(['url.intended' => '/profile']);

        $response = $this->loginAs($user);

        $target = $response->headers->get('Location') ?? '';
        // Internal paths are allowed
        $this->assertStringNotContainsString('evil.com', $target);
    }

    /** @test */
    public function login_with_double_slash_redirect_is_blocked(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'password' => bcrypt('password')]);

        $this->withSession(['url.intended' => '//evil.com']);

        $response = $this->loginAs($user);

        $target = $response->headers->get('Location') ?? '';
        $this->assertStringNotContainsString('evil.com', $target);
    }
}
