<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Mail\OtpMail;
use App\Mail\RegisterOtpMail;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpResendAndAdminLoginTest extends TestCase
{
    use RefreshDatabase;
    public function test_admin_can_login_with_username_and_redirects_to_admin_dashboard(): void
    {
        $adminPassword = 'TestAdminSecret#2026';
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'email'    => 'admin.utel@tera.com',
                'nama'     => 'Administrator',
                'password' => Hash::make($adminPassword),
                'role'     => 'Admin',
            ]
        );

        $response = $this->post('/login', [
            'login'    => 'admin',
            'password' => $adminPassword,
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_login_with_email_and_redirects_to_admin_dashboard(): void
    {
        $adminPassword = 'TestAdminSecret#2026';
        $admin = User::updateOrCreate(
            ['email' => 'admin.utel@tera.com'],
            [
                'username' => 'admin',
                'nama'     => 'Administrator',
                'password' => Hash::make($adminPassword),
                'role'     => 'Admin',
            ]
        );

        $response = $this->post('/login', [
            'login'    => 'admin.utel@tera.com',
            'password' => $adminPassword,
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_forgot_password_otp_can_be_resent(): void
    {
        Mail::fake();

        $user = User::firstOrCreate(
            ['email' => 'resend_test@tera.com'],
            [
                'username' => 'resenduser',
                'nama'     => 'Resend Tester',
                'password' => Hash::make('password123'),
                'role'     => 'Pelanggan',
            ]
        );

        // Kirim ulang OTP reset password
        $response = $this->post('/verify-otp/resend', [
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('otp.verify.form', ['email' => $user->email]));
        $response->assertSessionHas('status', 'Kode OTP baru telah dikirim ke email Anda.');

        Mail::assertSent(OtpMail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });

        $this->assertDatabaseHas('password_otp_codes', [
            'email' => $user->email,
            'type'  => 'password_reset',
        ]);
    }

    public function test_register_otp_can_be_resent(): void
    {
        Mail::fake();

        $email = 'register_resend@tera.com';
        
        // Simpan sesi pendaftaran pending
        DB::table('password_otp_codes')->where('email', $email)->delete();
        DB::table('password_otp_codes')->insert([
            'email'      => $email,
            'type'       => 'register',
            'otp'        => '111111',
            'payload'    => json_encode([
                'nama'     => 'Calon Pelanggan',
                'username' => 'calon_pelanggan',
                'email'    => $email,
                'password' => Hash::make('password123'),
            ]),
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post('/register/resend-otp', [
            'email' => $email,
        ]);

        $response->assertRedirect(route('register.otp.form', ['email' => $email]));
        $response->assertSessionHas('status', 'Kode OTP baru telah dikirim ke email Anda.');

        Mail::assertSent(RegisterOtpMail::class, function ($mail) use ($email) {
            return $mail->hasTo($email);
        });
    }

    public function test_login_page_and_csrf_endpoint_disable_caching(): void
    {
        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $this->assertStringContainsString('no-store', strtolower((string) $loginResponse->headers->get('Cache-Control')));

        $csrfResponse = $this->getJson('/csrf-token');
        $csrfResponse->assertOk()
            ->assertJsonStructure(['token']);
        $this->assertStringContainsString('no-store', strtolower((string) $csrfResponse->headers->get('Cache-Control')));
        $this->assertSame(session()->token(), $csrfResponse->json('token'));
    }

    public function test_login_tolerates_accidental_outer_whitespace_and_rejects_wrong_password(): void
    {
        $user = User::create([
            'username' => 'staff_trim_test',
            'nama'     => 'Staff Trim Test',
            'email'    => 'staff_trim@tera.com',
            'password' => Hash::make('Rahasia2026!'),
            'role'     => 'Admin',
        ]);

        // Password salah tetap ditolak
        $wrongResponse = $this->from('/login')->post('/login', [
            'login'    => 'staff_trim@tera.com',
            'password' => 'SalahTotal123',
        ]);
        $wrongResponse->assertRedirect('/login');
        $wrongResponse->assertSessionHasErrors('password');
        $this->assertGuest();

        // Spasi tak sengaja di awal/akhir email maupun password hasil copy-paste tetap berhasil login sekali jalan
        $okResponse = $this->post('/login', [
            'login'    => '  STAFF_TRIM@TERA.COM  ',
            'password' => " Rahasia2026! \n",
        ]);
        $okResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_stale_csrf_on_login_uses_calm_refresh_notice_instead_of_red_login_failed(): void
    {
        $session = $this->app['session.store'];
        $session->start();
        $oldToken = $session->token();

        $request = Request::create('/login', 'POST', [
            '_token'   => 'expired-stale-token-value',
            'login'    => 'admin@tera.com',
            'password' => 'password123',
        ]);
        $request->setLaravelSession($session);
        $this->app->instance('request', $request);

        $response = $this->app->make(ExceptionHandler::class)->render(
            $request,
            new TokenMismatchException('CSRF token mismatch.')
        );

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(url('/login'), $response->headers->get('Location'));
        $this->assertNotSame($oldToken, $session->token());
        $this->assertSame('Session Refreshed', $session->get('status_title'));
        $this->assertNull($session->get('error'));
        $this->assertSame('admin@tera.com', $session->get('_old_input.login'));
        $this->assertNull($session->get('_old_input.password'));
    }

    public function test_double_submit_stale_csrf_on_login_when_already_authenticated_redirects_to_dashboard(): void
    {
        $admin = User::create([
            'username' => 'admin_double_click',
            'nama'     => 'Admin Double Click',
            'email'    => 'admin_double@tera.com',
            'password' => Hash::make('Rahasia2026!'),
            'role'     => 'Admin',
        ]);

        $this->actingAs($admin);

        $session = $this->app['session.store'];
        $session->start();

        $request = Request::create('/login', 'POST', [
            '_token'   => 'expired-token-from-first-click',
            'login'    => 'admin_double@tera.com',
            'password' => 'Rahasia2026!',
        ]);
        $request->setLaravelSession($session);
        $this->app->instance('request', $request);

        $response = $this->app->make(ExceptionHandler::class)->render(
            $request,
            new TokenMismatchException('CSRF token mismatch.')
        );

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('admin.dashboard'), $response->headers->get('Location'));
    }

    public function test_stale_csrf_on_logout_redirects_cleanly_to_login(): void
    {
        $session = $this->app['session.store'];
        $session->start();

        $request = Request::create('/logout', 'POST', [
            '_token' => 'expired-stale-token-value',
        ]);
        $request->setLaravelSession($session);
        $this->app->instance('request', $request);

        $response = $this->app->make(ExceptionHandler::class)->render(
            $request,
            new TokenMismatchException('CSRF token mismatch.')
        );

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('login'), $response->headers->get('Location'));
        $this->assertSame('Session Ended', $session->get('status_title'));
        $this->assertNull($session->get('error'));
    }
}
