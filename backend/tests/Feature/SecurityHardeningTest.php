<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

// OWASP Top 10 checks: A02 security headers, A09 sign-in logging.
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_api_responses_send_security_headers(): void
    {
        $this->getJson('/api/me')
            ->assertUnauthorized()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

        public function test_signed_in_pages_are_not_cached_by_the_browser(): void
    {
        $admin = \App\Models\User::factory()->create([
            'role_id' => \App\Models\Role::firstOrCreate(['name' => 'admin'])->id,
        ]);

        $response = $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        // The tab guard that signs out after all tabs were closed is on the page.
        $response->assertSee("sessionStorage.getItem(TAB)", false);
    }

    public function test_login_has_no_keep_me_signed_in_option(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Keep me signed in')
            ->assertDontSee('Welcome');
    }

    public function test_session_cookie_ends_when_the_browser_closes(): void
    {
        $this->assertTrue((bool) config('session.expire_on_close'));
    }

    public function test_failed_website_login_is_logged_without_the_password(): void
    {
        Log::spy();

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'secret-pass', 'login_as' => 'admin']);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($msg, $ctx) => $msg === 'auth.failed'
                && $ctx['email'] === 'nobody@example.com'
                && ! in_array('secret-pass', $ctx, true))
            ->once();
    }

    public function test_failed_app_login_is_logged(): void
    {
        Log::spy();

        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($msg) => $msg === 'api.login.failed')
            ->once();
    }
}