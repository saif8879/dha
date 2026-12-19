<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginAddressesTest extends TestCase
{
    use RefreshDatabase;

    private const USER_LOGIN = '/login';

    private const ADMIN_LOGIN = '/admin/ganpatibappa.morya2027';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_users_and_platform_admins_sign_in_at_their_own_addresses(): void
    {
        // User sign-in pages post to a relative address, so the form stays on the origin the visitor opened
        // (www or not, http or https) and the session cookie matches. See "Keep web authentication on the correct origin".
        $this->get(self::USER_LOGIN)->assertOk()->assertSee('Email or mobile number')
            ->assertSee('action="'.self::USER_LOGIN.'"', false)
            ->assertDontSee('action="'.url(self::USER_LOGIN).'"', false)->assertDontSee('ganpatibappa');
        $this->get(self::ADMIN_LOGIN)->assertOk()->assertSee('Secure platform administration')
            ->assertSee('action="'.url(self::ADMIN_LOGIN).'"', false);
    }

    public function test_old_user_addresses_redirect_directly_to_login(): void
    {
        foreach (['/admin/authentication/login-email-or-mobile', '/authentication/login-email-or-mobile'] as $old) {
            $this->get($old)->assertMovedPermanently()->assertRedirect(self::USER_LOGIN);
            $this->get($old.'?ref=demo')->assertRedirect('/login?ref=demo');
        }
        $this->get('/admin/authentication/forgot-recover-access')->assertOk()->assertSee('href="'.self::USER_LOGIN.'"', false);
    }

    public function test_old_admin_address_is_gone_and_does_not_reveal_the_new_one(): void
    {
        $this->get('/admin/login')->assertNotFound()->assertDontSee('ganpatibappa');
        $this->post('/admin/login', ['email' => 'someone@example.test', 'password' => 'wrong'])->assertNotFound();
    }

    public function test_signed_out_visitors_are_sent_to_the_matching_sign_in_page(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(self::ADMIN_LOGIN);
        $this->get('/admin/dashboard/owner-dashboard')->assertRedirect(self::USER_LOGIN);
    }
}
