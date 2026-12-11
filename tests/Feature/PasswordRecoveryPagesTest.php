<?php

namespace Tests\Feature;

use Tests\TestCase;

class PasswordRecoveryPagesTest extends TestCase
{
    public function test_password_recovery_form_is_available_to_guests(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Recuperar acesso')
            ->assertSee(route('password.email'), false);
    }

    public function test_password_reset_form_contains_the_requested_token(): void
    {
        $this->get(route('password.reset', ['token' => 'example-token', 'email' => 'user@example.com']))
            ->assertOk()
            ->assertSee('name="token" value="example-token"', false)
            ->assertSee('user@example.com');
    }
}
