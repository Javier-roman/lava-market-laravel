<?php

namespace Tests\Unit;

use App\Rules\NoPersonalInfo;
use App\Rules\NotCommonPassword;
use Tests\TestCase;

/**
 * LAVA_PASSWORD_RULES_TESTS
 *
 * Verifica las reglas de contraseña:
 * - NotCommonPassword: bloquea contraseñas comunes
 * - NoPersonalInfo: bloquea contraseñas que contienen info personal del usuario
 */
class PasswordRulesTest extends TestCase
{
    // ──────────────────────────────────────────────────────────────
    // NotCommonPassword
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function password123_fails_not_common_password_rule(): void
    {
        $rule = new NotCommonPassword();

        $this->assertFalse($rule->passes('password', 'password123'));
        $this->assertEquals('PASSWORD_TOO_COMMON', $rule->message());
    }

    /** @test */
    public function strong_unique_password_passes_not_common_password_rule(): void
    {
        $rule = new NotCommonPassword();

        $this->assertTrue($rule->passes('password', 'P@ssw0rdLava99!'));
    }

    // ──────────────────────────────────────────────────────────────
    // NoPersonalInfo
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function password_containing_name_fails_no_personal_info_rule(): void
    {
        $rule = new NoPersonalInfo('Javier', 'other@example.com');

        $this->assertFalse($rule->passes('password', 'javier2024'));
        $this->assertEquals('PASSWORD_CONTAINS_PERSONAL_INFO', $rule->message());
    }

    /** @test */
    public function password_containing_email_local_fails_no_personal_info_rule(): void
    {
        $rule = new NoPersonalInfo('Other Name', 'test@lava.com');

        // 'test' is the local part of the email
        $this->assertFalse($rule->passes('password', 'test1234'));
    }

    /** @test */
    public function strong_unrelated_password_passes_both_rules(): void
    {
        $notCommon = new NotCommonPassword();
        $noPersonal = new NoPersonalInfo('Javier', 'test@lava.com');

        $password = 'Xk#9mP2!qRv';

        $this->assertTrue($notCommon->passes('password', $password));
        $this->assertTrue($noPersonal->passes('password', $password));
    }
}
