<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\PasswordResetController;
use App\Models\LoginHistory;
use App\Models\RememberToken;
use App\Models\Role;
use App\Models\User;
use App\Providers\FortifyServiceProvider;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * The 12 checks from the login-system requirements, against the mock's demo data.
 */
class LoginSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function login(string $username, string $password = 'demo1234', bool $remember = false)
    {
        // clients have their own page (user 2026-11-25): it posts portal=client
        $client = \App\Models\User::where('username', $username)->where('account_type', 'client')->exists();

        return $this->post(route('login.store'), array_filter(['username' => $username, 'password' => $password, 'remember' => $remember ? '1' : null, 'portal' => $client ? 'client' : null]));
    }

    /* 1. Employee can log in · 3. sent to the Employee Dashboard */
    public function test_employee_signs_in_and_lands_on_overview(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back')->assertSee('Username')
            ->assertDontSee('or try the demo as')->assertDontSee('demo1234');   // no demo section, no demo password

        $this->login('gary')->assertRedirect('/overview');
        $this->assertAuthenticatedAs($this->user('gary'));
        $this->get('/overview')->assertOk()->assertSee(', Gary')->assertSee('To do now');
        $this->assertDatabaseHas('login_histories', ['username' => 'gary', 'event' => 'login']);
        $this->assertNotNull($this->user('gary')->last_login_at);
    }

    /* 2. Client can log in · 3. same page, sent to the Client Dashboard */
    public function test_client_signs_in_on_the_same_page_and_lands_on_portal(): void
    {
        $this->login('orchid.minhanh')->assertRedirect('/portal');
        $this->get('/portal')->assertOk()->assertSee('Orchid Lane Holdings')->assertSee('Dashboard')->assertSee('Needs your input')
            ->assertDontSee('My tasks')->assertDontSee('Requirements forms');   // client menu only (Meridian client menu since 2026-11-23)
    }

    /* 3 + 9. Employees and clients are kept apart */
    public function test_clients_cannot_open_employee_pages_and_employees_cannot_open_client_pages(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        foreach (['/overview', '/my-tasks', '/later/clients', '/api/my-tasks'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->getJson('/api/me')->assertOk()->assertJson(['account_type' => 'client', 'permissions' => ['portal']]);

        $this->actingAs($this->user('gary'));
        $this->get('/portal')->assertForbidden();
        $this->getJson('/api/portal')->assertForbidden();
        $this->getJson('/api/my-tasks')->assertOk()->assertJsonFragment(['name' => 'API endpoints']);
    }

    /* 9. Role permissions inside the employee area */
    public function test_role_permissions_decide_which_pages_open(): void
    {
        $this->actingAs($this->user('gary'));             // staff
        $this->get('/later/audit')->assertForbidden();
        $this->get('/later/teams')->assertOk();

        $this->actingAs($this->user('tang'));             // System Admin
        $this->get('/later/audit')->assertOk();
        $this->get('/later/settings')->assertOk();

        $this->actingAs($this->user('designer.a'));       // partner
        $this->get('/later/teams')->assertForbidden();
        $this->get('/my-tasks')->assertOk();
    }

    /* 4. Wrong details are rejected, with one message that does not tell which part is wrong */
    public function test_wrong_username_or_password_is_rejected(): void
    {
        $this->login('gary', 'wrong-password1')->assertSessionHasErrors(['username' => 'Username or password is wrong. Try again.']);
        $this->login('nobody.here', 'whatever1')->assertSessionHasErrors(['username' => 'Username or password is wrong. Try again.']);
        $this->login('gary@ln.test')->assertSessionHasErrors('username');     // email is not a username
        $this->post(route('login.store'), [])->assertSessionHasErrors(['username', 'password']);
        $this->assertGuest();
        $this->assertSame(2, LoginHistory::where('event', 'login_failed')->whereIn('username', ['gary', 'nobody.here'])->count());
    }

    /* 4. Three wrong passwords switch the account off (Employees › Account = off), 2026-11-21 */
    public function test_three_wrong_passwords_switch_the_account_off(): void
    {
        $wrong = 'Username or password is wrong. Try again.';
        $this->login('ivan', 'Wrong_1')->assertSessionHasErrors(['username' => $wrong]);
        $this->login('ivan', 'Wrong_2')->assertSessionHasErrors(['username' => $wrong]);
        $this->login('ivan', 'Wrong_3')->assertSessionHasErrors(['username' => FortifyServiceProvider::lockedMessage()]);   // the 3rd

        $ivan = $this->user('ivan');
        $this->assertFalse($ivan->is_active);   // the Account switch is off
        $this->assertTrue($ivan->isLocked());
        $this->assertStringContainsString('switched off after 3 wrong passwords', FortifyServiceProvider::lockedMessage());
        // even the right password is refused now
        $this->login('ivan')->assertSessionHasErrors(['username' => FortifyServiceProvider::lockedMessage()]);
        $this->assertGuest();
        $this->assertDatabaseHas('security_logs', ['user_id' => $ivan->id, 'event' => 'account_locked']);
    }

    public function test_a_successful_sign_in_starts_the_count_again(): void
    {
        $wrong = 'Username or password is wrong. Try again.';
        $this->login('ivan', 'Wrong_1');
        $this->login('ivan', 'Wrong_2');
        $this->assertSame(2, $this->user('ivan')->failed_login_count);

        $this->login('ivan')->assertRedirect('/overview');   // right password after 2 wrong ones
        $this->assertSame(0, $this->user('ivan')->failed_login_count);
        $this->post(route('logout'));

        // 2 more wrong ones are only 2 in a row, so the account stays on
        $this->login('ivan', 'Wrong_3')->assertSessionHasErrors(['username' => $wrong]);
        $this->login('ivan', 'Wrong_4')->assertSessionHasErrors(['username' => $wrong]);
        $this->assertTrue($this->user('ivan')->is_active);
        $this->assertSame(2, $this->user('ivan')->failed_login_count);
    }

    public function test_system_admin_is_never_switched_off_but_sees_the_same_message(): void
    {
        $tang = $this->user('tang');
        $this->assertTrue($tang->isSystemAdmin());
        $this->login('tang', 'Wrong_1');
        $this->login('tang', 'Wrong_2');
        $this->login('tang', 'Wrong_3')->assertSessionHasErrors(['username' => FortifyServiceProvider::lockedMessage()]);   // same as everyone

        $tang->refresh();
        $this->assertTrue($tang->is_active);
        $this->assertFalse($tang->isLocked());
        $this->assertDatabaseMissing('security_logs', ['user_id' => $tang->id, 'event' => 'account_locked']);
        $this->login('tang')->assertSessionHasNoErrors();   // the right password still works
        $this->assertAuthenticatedAs($tang);
    }

    public function test_switched_off_account_gets_no_reset_email_and_the_command_switches_it_on(): void
    {
        Notification::fake();
        $ivan = $this->user('ivan');
        $token = Password::broker()->createToken($ivan);   // a link asked for before the account was switched off
        foreach (['Wrong_1', 'Wrong_2', 'Wrong_3'] as $password) {
            $this->login('ivan', $password);
        }
        $this->assertFalse($ivan->refresh()->is_active);

        // Forgot password does not unlock it: same answer, but no email, and an old link does not work
        $this->post('/forgot-password', ['email' => $ivan->email])->assertSessionHas('status', PasswordResetController::SENT);
        Notification::assertNothingSent();
        $this->post('/reset-password', ['token' => $token, 'username' => 'ivan', 'password' => 'Fresh_2026x', 'password_confirmation' => 'Fresh_2026x'])
            ->assertSessionHasErrors(['password' => PasswordResetController::BAD_LINK]);

        // switching the Account back on (until the Employees page exists: the server command)
        $this->artisan('pms:account-on', ['username' => 'ivan'])->expectsOutput('ivan can sign in again.')->assertSuccessful();
        $this->artisan('pms:account-on', ['username' => 'no.such.person'])->assertFailed();
        $ivan->refresh();
        $this->assertTrue($ivan->is_active);
        $this->assertNull($ivan->locked_at);
        $this->assertSame(0, $ivan->failed_login_count);
        $this->assertDatabaseHas('security_logs', ['user_id' => $ivan->id, 'event' => 'account_switched_on']);
        $this->login('ivan')->assertRedirect('/overview');
    }

    public function test_switched_off_account_cannot_sign_in(): void
    {
        $this->user('rex')->forceFill(['is_active' => false])->save();
        $this->login('rex')->assertSessionHasErrors(['username' => 'This account is switched off. Ask your System Admin or General Manager.']);
        $this->assertGuest();
    }

    /* 5. Remember me: hashed token, works in a new session, expires, revoked on logout */
    public function test_remember_me_uses_a_hashed_expiring_token(): void
    {
        $res = $this->login('gary', 'demo1234', true)->assertRedirect('/overview');
        $name = Auth::guard('web')->getRecallerName();
        $cookie = $res->getCookie($name, false);
        $this->assertNotNull($cookie, 'Remember me cookie was not set');
        $this->assertGreaterThan(now()->addDays(29)->timestamp, $cookie->getExpiresTime());

        // the cookie is encrypted; the database only has a SHA-256 hash of the token
        $plain = CookieValuePrefix::remove(Crypt::decryptString($cookie->getValue()));
        [, $token] = explode('|', $plain);
        $row = RememberToken::firstOrFail();
        $this->assertSame(hash('sha256', $token), $row->token_hash);
        $this->assertNotSame($token, $row->token_hash);
        $this->assertNull($this->user('gary')->getAttributes()['remember_token']);
        $this->assertTrue($row->expires_at->greaterThan(now()->addDays(29)));

        // new browser session with only the cookie → signed in again
        $this->flushSession();
        Auth::forgetGuards();
        $this->withUnencryptedCookie($name, $cookie->getValue())->get('/overview')->assertOk()->assertSee(', Gary');
        $this->assertDatabaseHas('login_histories', ['username' => 'gary', 'event' => 'login', 'via_remember' => true]);

        // sign out → this device's token is deleted, the cookie no longer works
        $this->post(route('logout'))->assertRedirect();
        $this->assertSame(0, RememberToken::count());
        $this->flushSession();
        Auth::forgetGuards();
        $this->withUnencryptedCookie($name, $cookie->getValue())->get('/overview')->assertRedirect('/login');
    }

    public function test_expired_remember_token_is_refused(): void
    {
        $res = $this->login('gary', 'demo1234', true);
        $name = Auth::guard('web')->getRecallerName();
        $cookie = $res->getCookie($name, false);
        RememberToken::query()->update(['expires_at' => now()->subMinute()]);

        $this->flushSession();
        Auth::forgetGuards();
        $this->withUnencryptedCookie($name, $cookie->getValue())->get('/overview')->assertRedirect('/login');
    }

    /* 6. Forgot password: asked for by email, emailed, time-limited, single-use token; same answer for unknown emails */
    public function test_forgot_password_flow(): void
    {
        Notification::fake();
        $this->get('/forgot-password')->assertOk()->assertSee('Forgot your password?')->assertSee('name="email"', false);

        $this->post('/forgot-password', ['email' => 'nobody@ln.test'])->assertSessionHas('status', PasswordResetController::SENT);
        Notification::assertNothingSent();
        $this->post('/forgot-password', ['email' => ' GARY@ln.test '])->assertSessionHas('status', PasswordResetController::SENT);   // case and spaces do not matter
        $gary = $this->user('gary');

        $token = null;
        Notification::assertSentTo($gary, ResetPassword::class, function (ResetPassword $n) use (&$token, $gary) {
            $token = $n->token;

            return str_ends_with((string) $n->toMail($gary)->actionUrl, '/reset-password/'.$n->token.'/gary');
        });
        $this->assertNotSame($token, \DB::table('password_reset_tokens')->value('token'));   // stored hashed

        $this->get('/reset-password/'.$token.'/gary')->assertOk()->assertSee('Set a new password');
        $this->post('/reset-password', ['token' => $token, 'username' => 'gary', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => $token, 'username' => 'gary', 'password' => 'New_Pass2026', 'password_confirmation' => 'New_Pass2026'])
            ->assertRedirect('/login')->assertSessionHas('status');
        $this->assertTrue(Hash::check('New_Pass2026', $gary->refresh()->password));
        $this->assertDatabaseHas('security_logs', ['user_id' => $gary->id, 'event' => 'password_reset']);

        // the same link cannot be used again, and opening it again shows nothing about the account
        $this->post('/reset-password', ['token' => $token, 'username' => 'gary', 'password' => 'Another_2026', 'password_confirmation' => 'Another_2026'])
            ->assertSessionHasErrors(['password' => PasswordResetController::BAD_LINK]);
        $this->get('/reset-password/'.$token.'/gary')->assertRedirect('/forgot-password');
        $this->login('gary', 'New_Pass2026')->assertRedirect('/overview');
    }

    public function test_forgot_password_needs_an_email_and_skips_switched_off_accounts(): void
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => ''])->assertSessionHasErrors(['email' => 'Enter your email address.']);
        $this->post('/forgot-password', ['email' => 'gary'])->assertSessionHasErrors('email');   // a username is not an email

        $this->user('gary')->forceFill(['is_active' => false])->save();
        $this->post('/forgot-password', ['email' => 'gary@ln.test'])->assertSessionHas('status', PasswordResetController::SENT);
        Notification::assertNothingSent();
    }

    public function test_forgot_password_mail_failure_is_logged_not_shown(): void
    {
        Log::spy();
        Password::shouldReceive('broker->sendResetLink')->once()
            ->andThrow(new TransportException('Connection could not be established with host "smtp.example.test:587"'));

        $this->post('/forgot-password', ['email' => 'gary@ln.test'])
            ->assertRedirect()->assertSessionHas('status', PasswordResetController::SENT);   // same answer, no 500 page

        Log::shouldHaveReceived('error')->once()->withArgs(fn ($message) => $message === 'Password reset email could not be sent');
        $this->assertDatabaseMissing('security_logs', ['event' => 'password_reset_requested']);
    }

    public function test_reset_token_expires(): void
    {
        $gary = $this->user('gary');
        $token = Password::broker()->createToken($gary);
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['token' => $token, 'username' => 'gary', 'password' => 'New_Pass2026', 'password_confirmation' => 'New_Pass2026'])
            ->assertSessionHasErrors(['password' => PasswordResetController::BAD_LINK]);
    }


    /* Security review 2026-11-21 ---------------------------------------------------------------- */

    public function test_sign_in_pages_show_no_real_usernames_or_emails(): void
    {
        $people = User::pluck('username')->merge(User::whereNotNull('email')->pluck('email'));
        foreach (['/login', '/forgot-password'] as $page) {
            preg_match_all('/placeholder="([^"]*)"/', $this->get($page)->assertOk()->getContent(), $found);
            $this->assertNotEmpty($found[1], $page);
            foreach ($found[1] as $placeholder) {
                $this->assertStringNotContainsString('e.g.', $placeholder, $page);
                foreach ($people as $sample) {
                    $this->assertStringNotContainsStringIgnoringCase($sample, $placeholder, "{$page} shows {$sample}");
                }
            }
        }
    }

    public function test_new_password_needs_8_characters_upper_lower_number_and_symbol(): void
    {
        $token = Password::broker()->createToken($this->user('gary'));
        $weak = [
            'Ne_Pa26',        // 7 characters
            'new_pass2026',   // no uppercase
            'NEW_PASS2026',   // no lowercase
            'New_Password',   // no number
            'NewPass2026',    // no symbol
        ];
        foreach ($weak as $password) {
            $this->post('/reset-password', ['token' => $token, 'username' => 'gary', 'password' => $password, 'password_confirmation' => $password])
                ->assertSessionHasErrors('password');
        }
        $this->post('/reset-password', ['token' => $token, 'username' => 'gary', 'password' => 'New-Pass2026', 'password_confirmation' => 'New-Pass2026'])
            ->assertRedirect('/login');   // "-" counts as a symbol
    }

    public function test_wrong_reset_link_shows_nothing_about_the_account(): void
    {
        $this->user('joe.ho')->forceFill(['two_factor_secret' => encrypt((new Google2FA)->generateSecretKey()), 'two_factor_confirmed_at' => now()])->save();

        // a made-up token: no name, no 2FA field, only "ask for a new link"
        $this->get('/reset-password/made-up-token/joe.ho')
            ->assertRedirect('/forgot-password')->assertSessionHasErrors(['email' => PasswordResetController::BAD_LINK]);
        $this->followingRedirects()->get('/reset-password/made-up-token/joe.ho')
            ->assertSee(PasswordResetController::BAD_LINK)->assertDontSee('joe.ho')->assertDontSee('authenticator');

        // sending the form with a made-up token: same answer, the 2FA code is never asked for
        $this->post('/reset-password', ['token' => 'made-up-token', 'username' => 'joe.ho', 'password' => 'New_Pass2026', 'password_confirmation' => 'New_Pass2026'])
            ->assertSessionHasErrors(['password' => PasswordResetController::BAD_LINK])->assertSessionDoesntHaveErrors('code');
    }

    public function test_unknown_username_and_system_admin_get_the_same_messages_as_a_real_account(): void
    {
        // the message the person actually sees on the sign-in page
        $seen = function (string $username, string $password): string {
            $html = $this->from('/login')->followingRedirects()->post(route('login.store'), ['username' => $username, 'password' => $password])->getContent();
            preg_match('/id="l-err"[^>]*>([^<]*)</', $html, $m);

            return html_entity_decode(trim($m[1] ?? ''));
        };
        for ($try = 1; $try <= User::MAX_FAILED_LOGINS + 1; $try++) {   // 3 tries, and one more after the switch-off
            $real = $seen('gary', 'Wrong_'.$try);
            $this->assertNotSame('', $real, "try {$try}");
            $this->assertSame($real, $seen('no.such.person', 'Wrong_'.$try), "unknown username, try {$try}");
            $this->assertSame($real, $seen('tang', 'Wrong_'.$try), "System Admin, try {$try}");
        }
        $this->assertSame(FortifyServiceProvider::lockedMessage(), $real);
    }

    public function test_reset_signs_out_every_session_of_the_account(): void
    {
        config(['session.driver' => 'database']);
        $gary = $this->user('gary');
        \DB::table('sessions')->insert(['id' => 'someone-signed-in-as-gary', 'user_id' => $gary->id, 'ip_address' => '203.0.113.9', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);

        $token = Password::broker()->createToken($gary);
        $this->post('/reset-password', ['token' => $token, 'username' => 'gary', 'password' => 'New_Pass2026', 'password_confirmation' => 'New_Pass2026'])->assertRedirect('/login');
        $this->assertDatabaseMissing('sessions', ['user_id' => $gary->id]);
    }

    public function test_choosing_own_password_signs_out_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $client = $this->user('orchid.quocbao');
        \DB::table('sessions')->insert(['id' => 'old-device', 'user_id' => $client->id, 'ip_address' => '203.0.113.9', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);

        $this->login('orchid.quocbao');
        $this->post('/change-password', ['password' => 'Orchid_2026', 'password_confirmation' => 'Orchid_2026'])->assertRedirect('/portal');
        $this->assertDatabaseMissing('sessions', ['id' => 'old-device']);
        $this->get('/portal')->assertOk();   // this device stays signed in
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/login')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeaderMissing('Strict-Transport-Security');   // only on https
    }

    /* Sign-in page sends the form with AJAX (2026-11-22) ------------------------------------------------ */

    public function test_ajax_sign_in_answers_with_json(): void
    {
        // wrong password: error as JSON, no page reload needed
        $this->postJson(route('login.store'), ['username' => 'gary', 'password' => 'Wrong_1'])
            ->assertStatus(422)->assertJsonPath('errors.username.0', 'Username or password is wrong. Try again.');
        $this->assertGuest();

        // right password: says where to go
        $this->postJson(route('login.store'), ['username' => 'gary', 'password' => 'demo1234'])
            ->assertOk()->assertJson(['two_factor' => false, 'redirect' => route('overview')]);
        $this->assertAuthenticatedAs($this->user('gary'));
        $this->post(route('logout'));

        // an account with 2FA: not signed in yet, the page goes to the code page
        $this->user('joe.ho')->forceFill(['two_factor_secret' => encrypt((new Google2FA)->generateSecretKey()), 'two_factor_confirmed_at' => now()])->save();
        $this->postJson(route('login.store'), ['username' => 'joe.ho', 'password' => 'demo1234'])->assertOk()->assertJson(['two_factor' => true]);
        $this->assertGuest();
    }

    public function test_sixth_sign_in_in_a_minute_is_blocked(): void
    {
        for ($try = 1; $try <= 5; $try++) {
            $this->postJson(route('login.store'), ['username' => 'no.such.person', 'password' => 'Wrong_'.$try])->assertStatus(422);
        }
        $this->postJson(route('login.store'), ['username' => 'no.such.person', 'password' => 'Wrong_6'])
            ->assertStatus(429)->assertHeader('Retry-After');   // the page shows "Try again in N seconds"
    }

    public function test_password_field_blocks_copy_cut_and_drag_but_not_paste(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('oncopy="return false" oncut="return false" ondragstart="return false"', false)
            ->assertDontSee('onpaste', false);   // password managers paste (user 2026-11-26: paste stays allowed)
    }

    public function test_landing_page_and_dashboard_need_a_sign_in(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');

        $this->actingAs($this->user('gary'));
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/overview');   // employees' home

        $this->actingAs($this->user('orchid.minhanh'));
        $this->get('/dashboard')->assertRedirect('/portal');      // clients' home
    }

    public function test_two_factor_qr_code_is_never_inverted(): void
    {
        // Google Authenticator cannot read a light-on-dark QR code, so dark mode must not invert it
        \App\Models\SystemSetting::put('two_factor_enabled', true);
        $this->actingAs($this->user('gary'))->withSession(['auth.password_confirmed_at' => time()]);
        Livewire::test(\App\Livewire\MyProfile::class)
            ->call('startSetup')
            ->assertSeeHtml('data-test="two-factor-qr-code"')
            ->assertSeeHtml('<svg')
            ->assertDontSeeHtml('invert(');
    }

    /* 7. 2FA: needed at sign-in when on; wrong codes refused; recovery code works once; also needed for a reset */
    public function test_two_factor_sign_in(): void
    {
        $g2fa = new Google2FA;
        $secret = $g2fa->generateSecretKey();
        $joe = $this->user('joe.ho');
        $joe->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['rescue-code-0001', 'rescue-code-0002'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->login('joe.ho')->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->get(route('two-factor.login'))->assertOk()->assertSee('Authentication code');

        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseHas('login_histories', ['username' => 'joe.ho', 'event' => 'two_factor_failed']);

        $this->login('joe.ho');
        $this->post(route('two-factor.login.store'), ['code' => $g2fa->getCurrentOtp($secret)])->assertRedirect('/overview');
        $this->assertAuthenticatedAs($joe);

        // recovery code: works once
        $this->post(route('logout'));
        $this->login('joe.ho');
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'rescue-code-0001'])->assertRedirect('/overview');
        $this->post(route('logout'));
        $this->login('joe.ho');
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'rescue-code-0001'])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();

        // forgot password on a 2FA account also needs a code
        $token = Password::broker()->createToken($joe);
        $this->get('/reset-password/'.$token.'/joe.ho')->assertSee('Code from your authenticator app');
        $this->post('/reset-password', ['token' => $token, 'username' => 'joe.ho', 'password' => 'New_Pass2026', 'password_confirmation' => 'New_Pass2026'])
            ->assertSessionHasErrors('code');
        $this->post('/reset-password', ['token' => $token, 'username' => 'joe.ho', 'password' => 'New_Pass2026', 'password_confirmation' => 'New_Pass2026', 'code' => 'rescue-code-0002'])
            ->assertRedirect('/login');
    }

    public function test_two_factor_can_be_enabled_from_security_settings(): void
    {
        \App\Models\SystemSetting::put('two_factor_enabled', true);   // System Admin turned 2FA on (Global Settings)
        $gary = $this->user('gary');
        $this->actingAs($gary)->withSession(['auth.password_confirmed_at' => time()]);
        $this->get(route('profile.edit'))->assertOk()->assertSee('Turn on two-factor authentication')->assertSee('Remembered devices');

        $this->post('/user/two-factor-authentication')->assertRedirect();
        $gary->refresh();
        $this->assertNotNull($gary->two_factor_secret);
        $this->assertStringNotContainsString(decrypt($gary->two_factor_secret), $gary->getRawOriginal('two_factor_secret'));   // stored encrypted
        $this->getJson('/user/two-factor-qr-code')->assertOk()->assertJsonStructure(['svg', 'url']);
        $this->getJson('/user/two-factor-recovery-codes')->assertOk()->assertJsonCount(8);

        $code = (new Google2FA)->getCurrentOtp(decrypt($gary->two_factor_secret));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertRedirect();
        $this->assertTrue($gary->refresh()->hasEnabledTwoFactorAuthentication());
        $this->assertDatabaseHas('security_logs', ['user_id' => $gary->id, 'event' => 'two_factor_enabled']);

        $this->delete('/user/two-factor-authentication')->assertRedirect();
        $this->assertFalse($gary->refresh()->hasEnabledTwoFactorAuthentication());
    }

    /* 8. Logout */
    public function test_logout_ends_the_session(): void
    {
        $this->login('gary');
        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
        $this->get('/my-tasks')->assertRedirect('/login');
        $this->assertDatabaseHas('login_histories', ['username' => 'gary', 'event' => 'logout']);
    }

    /* Mock "Choose your password": a password set by someone else must be changed first */
    public function test_first_sign_in_must_choose_own_password(): void
    {
        $this->user('orchid.quocbao')->forceFill(['password' => 'Given_2026a'])->save();   // given password that meets the rule
        $this->login('orchid.quocbao', 'Given_2026a')->assertRedirect('/portal');
        $this->get('/portal')->assertRedirect('/change-password');
        $this->get('/change-password')->assertOk()->assertSee('Choose your password');
        $this->post('/change-password', ['password' => 'Given_2026a', 'password_confirmation' => 'Given_2026a'])
            ->assertSessionHasErrors(['password' => 'Choose a password that is different from the one you were given.']);
        $this->post('/change-password', ['password' => 'Orchid_2026', 'password_confirmation' => 'Orchid_2026'])->assertRedirect('/portal');
        $this->get('/portal')->assertOk();
    }

    /* 10. The existing mock functions are still there */
    public function test_existing_pages_still_work(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $this->get('/my-tasks')->assertOk()->assertSee('My tasks')->assertDontSee('heading="Tasks you review"', false);   // taken away 2026-11-25
        $this->get('/overview')->assertOk()->assertSee('Waiting for your review');
        $this->get('/settings/profile')->assertOk();
        $this->get('/employees')->assertOk();   // built 2026-11-22 (minimal version)
        foreach (['work', 'time', 'clients', 'templates', 'teams', 'orgchart'] as $p) {
            $this->get('/later/'.$p)->assertOk();
        }
    }

    /* 12. Keys and relationships are enforced */
    public function test_foreign_keys_and_unique_keys_are_enforced(): void
    {
        $gary = $this->user('gary');
        $this->assertSame('Back End', $gary->employee->department->name);
        $this->assertSame('Orchid Lane Holdings', $this->user('orchid.minhanh')->clientContact->client->name);
        $this->assertSame('staff', $gary->role->key);

        try {   // a role that people still have cannot be deleted
            Role::where('key', 'staff')->delete();
            $this->fail('Role with users was deleted');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
        try {   // usernames are unique
            User::create(['name' => 'Copy', 'username' => 'gary', 'password' => 'x', 'role_id' => $gary->role_id]);
            $this->fail('Duplicate username was saved');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }
}
