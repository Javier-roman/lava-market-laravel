<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function changing_password_from_profile_invalidates_reset_tokens(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password'          => bcrypt('OldPass!123'),
            'email'             => 'test@example.com',
        ]);

        // Insert a pending reset token manually
        DB::table('password_resets')->insert([
            'email'      => $user->email,
            'token'      => Hash::make('fake-token'),
            'created_at' => now(),
        ]);

        $this->assertDatabaseHas('password_resets', ['email' => $user->email]);

        // Change password from profile
        $this->actingAs($user)->putJson(route('profile.password.update'), [
            'current_password'      => 'OldPass!123',
            'password'              => 'NewStr0ng!Pass#99',
            'password_confirmation' => 'NewStr0ng!Pass#99',
        ]);

        // Token must be gone
        $this->assertDatabaseMissing('password_resets', ['email' => $user->email]);
    }

    /** @test */
    public function requesting_two_reset_tokens_second_token_supersedes_first(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        // Request first token
        $this->postJson(route('password.email'), ['email' => $user->email]);
        $count1 = DB::table('password_resets')->where('email', $user->email)->count();

        // Request second token
        $this->postJson(route('password.email'), ['email' => $user->email]);

        // Laravel replaces old tokens - there should be only one record
        $count = DB::table('password_resets')->where('email', $user->email)->count();
        $this->assertEquals(1, $count);
    }
}
