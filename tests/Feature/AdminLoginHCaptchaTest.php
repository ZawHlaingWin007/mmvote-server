<?php

namespace Tests\Feature;

use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SettingMiddleware;
use App\Setting;
use App\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class AdminLoginHCaptchaTest extends TestCase
{
    protected $guard;

    protected function setUp(): void
    {
        parent::setUp();

        // Exercise the real login route without requiring a settings or users database.
        $this->withoutMiddleware([SettingMiddleware::class, RedirectIfAuthenticated::class]);
        config([
            'services.hcaptcha.sitekey' => 'test-site-key',
            'services.hcaptcha.secret' => 'test-secret-key',
        ]);

        $this->guard = Mockery::mock(StatefulGuard::class);
        Auth::shouldReceive('guard')->andReturn($this->guard);
    }

    /** @dataProvider missingOrMalformedTokens */
    public function test_missing_or_malformed_captcha_blocks_credentials($token)
    {
        Http::fake();
        $this->guard->shouldNotReceive('attempt');

        $this->postJson('/admin/login', $this->credentials($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('h-captcha-response');

        Http::assertNothingSent();
    }

    public function missingOrMalformedTokens(): array
    {
        return [[null], [''], [['invalid']]];
    }

    /** @dataProvider missingKeys */
    public function test_missing_configuration_blocks_credentials($key)
    {
        Http::fake();
        config(['services.hcaptcha.'.$key => null]);
        $this->guard->shouldNotReceive('attempt');

        $this->postJson('/admin/login', $this->credentials())
            ->assertStatus(422)
            ->assertJsonValidationErrors('h-captcha-response');

        Http::assertNothingSent();
    }

    public function missingKeys(): array
    {
        return [['sitekey'], ['secret']];
    }

    /** @dataProvider rejectedResponses */
    public function test_unsuccessful_verification_blocks_credentials($body, $status)
    {
        Http::fake(['api.hcaptcha.com/*' => Http::response($body, $status)]);
        $this->guard->shouldNotReceive('attempt');

        $this->postJson('/admin/login', $this->credentials())
            ->assertStatus(422)
            ->assertJsonValidationErrors('h-captcha-response');
    }

    public function rejectedResponses(): array
    {
        return [
            'invalid token' => [['success' => false, 'error-codes' => ['invalid-input-response']], 200],
            'expired token' => [['success' => false, 'error-codes' => ['expired-input-response']], 200],
            'reused token' => [['success' => false, 'error-codes' => ['already-seen-response']], 200],
            'service unavailable' => [['success' => true], 503],
            'malformed response' => ['not json', 200],
            'missing success' => [[], 200],
            'non-boolean success' => [['success' => 'true'], 200],
        ];
    }

    public function test_connection_failure_blocks_credentials()
    {
        Http::fake(function () {
            throw new ConnectionException('Verification timed out.');
        });
        $this->guard->shouldNotReceive('attempt');

        $this->postJson('/admin/login', $this->credentials())
            ->assertStatus(422)
            ->assertJsonValidationErrors('h-captcha-response');
    }

    public function test_valid_captcha_and_credentials_allow_login()
    {
        Http::fake(['api.hcaptcha.com/*' => Http::response(['success' => true])]);
        $this->guard->shouldReceive('attempt')->once()
            ->with(['email' => 'admin@example.com', 'password' => 'password'], false)
            ->andReturn(true);
        $this->guard->shouldReceive('user')->once()->andReturn(new User());

        $this->post('/admin/login', $this->credentials())
            ->assertRedirect('/admin/redirect');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.hcaptcha.com/siteverify'
                && $request->method() === 'POST'
                && $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded')
                && $request['secret'] === 'test-secret-key'
                && $request['sitekey'] === 'test-site-key'
                && $request['response'] === 'test-token'
                && $request['remoteip'] === '127.0.0.1';
        });
        Http::assertSentCount(1);
    }

    public function test_valid_captcha_still_requires_valid_credentials_and_preserves_throttling()
    {
        Http::fake(['api.hcaptcha.com/*' => Http::response(['success' => true])]);
        $this->guard->shouldReceive('attempt')->times(5)->andReturn(false);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/admin/login', $this->credentials())
                ->assertStatus(422)
                ->assertJsonValidationErrors('email');
        }

        $this->postJson('/admin/login', $this->credentials())->assertStatus(429);
    }

    public function test_failed_captcha_redirects_with_a_visible_error()
    {
        Http::fake();
        $this->guard->shouldNotReceive('attempt');

        $this->from('/admin/login')->post('/admin/login', $this->credentials(null))
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('h-captcha-response');

        $this->withViewErrors(['h-captcha-response' => trans('auth.hcaptcha_required')])
            ->view('auth.login', ['setting' => new Setting()])
            ->assertSee(trans('auth.hcaptcha_required'))
            ->assertSee('data-sitekey="test-site-key"', false)
            ->assertSee('https://js.hcaptcha.com/1/api.js', false)
            ->assertDontSee('test-secret-key');
    }

    protected function credentials($token = 'test-token'): array
    {
        return [
            'email' => 'admin@example.com',
            'password' => 'password',
            'h-captcha-response' => $token,
        ];
    }
}
