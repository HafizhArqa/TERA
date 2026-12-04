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

    public function test_admin_forgot_password_and_resend_route_otp_to_company_email_and_complete_reset(): void
    {
        Mail::fake();
        config(['tera.admin_recovery_email' => 'pt.utama@ymail.com']);

        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'email'    => 'admin.utel@tera.com',
                'nama'     => 'Administrator UTEL',
                'password' => Hash::make('OldAdminPass#2026'),
                'role'     => 'Admin',
            ]
        );
        // Simulasikan admin sedang terkunci setelah salah password 3x
        $admin->forceFill([
            'failed_login_attempts' => 3,
            'login_locked_until'    => now()->addHours(2),
            'lockout_count'         => 1,
        ])->save();

        // 1. Minta OTP reset password memakai admin.utel@tera.com
        $capturedOtp = null;
        $requestRes = $this->post('/forgot-password', [
            'email' => 'admin.utel@tera.com',
        ]);

        $requestRes->assertRedirect(route('otp.verify.form', ['email' => 'admin.utel@tera.com']));
        $requestRes->assertSessionHas('status');
        $this->assertStringContainsString('pt***@ymail.com', (string) session('status'));

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;
            return $mail->hasTo('pt.utama@ymail.com')
                && !$mail->hasTo('admin.utel@tera.com')
                && $mail->email === 'admin.utel@tera.com';
        });
        $this->assertNotNull($capturedOtp);

        // 2. Halaman verifikasi OTP menampilkan tujuan email PT tersamar, bukan membocorkan alamat penuh
        $verifyPage = $this->get(route('otp.verify.form', ['email' => 'admin.utel@tera.com']));
        $verifyPage->assertOk();
        $verifyPage->assertSee('pt***@ymail.com');
        $verifyPage->assertDontSee('pt.utama@ymail.com');

        // 3. Kirim ulang OTP juga masuk ke pt.utama@ymail.com
        $resentOtp = null;
        $resendRes = $this->post('/verify-otp/resend', [
            'email' => 'admin.utel@tera.com',
        ]);
        $resendRes->assertRedirect(route('otp.verify.form', ['email' => 'admin.utel@tera.com']));

        Mail::assertSent(OtpMail::class, 2);
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$resentOtp, $capturedOtp) {
            if ($mail->otp !== $capturedOtp) {
                $resentOtp = $mail->otp;
            }
            return $mail->hasTo('pt.utama@ymail.com') && $mail->email === 'admin.utel@tera.com';
        });
        $activeOtp = $resentOtp ?: $capturedOtp;

        // 4. Verifikasi OTP -> dapat token reset -> simpan password baru & buka kunci lockout
        $verifyRes = $this->post('/verify-otp', [
            'email' => 'admin.utel@tera.com',
            'otp'   => $activeOtp,
        ]);
        $verifyRes->assertStatus(302);
        $location = (string) $verifyRes->headers->get('Location');
        $this->assertStringContainsString('/reset-password/', $location);

        preg_match('#/reset-password/([^?]+)#', $location, $m);
        $token = $m[1] ?? '';
        $this->assertNotSame('', $token);

        $resetRes = $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => 'admin.utel@tera.com',
            'password'              => 'NewAdminPass#2026',
            'password_confirmation' => 'NewAdminPass#2026',
        ]);
        $resetRes->assertRedirect(route('login'));

        $admin->refresh();
        $this->assertTrue(Hash::check('NewAdminPass#2026', $admin->password));
        $this->assertSame(0, (int) $admin->failed_login_attempts);
        $this->assertNull($admin->login_locked_until);

        // 5. Login langsung berhasil dengan password baru
        $loginRes = $this->post('/login', [
            'login'    => 'admin.utel@tera.com',
            'password' => 'NewAdminPass#2026',
        ]);
        $this->assertAuthenticatedAs($admin);
        $loginRes->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_also_trigger_forgot_password_using_company_recovery_email(): void
    {
        Mail::fake();
        config(['tera.admin_recovery_email' => 'pt.utama@ymail.com']);

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'email'    => 'admin.utel@tera.com',
                'nama'     => 'Administrator UTEL',
                'password' => Hash::make('AdminPass#2026'),
                'role'     => 'Admin',
            ]
        );

        $res = $this->post('/forgot-password', [
            'email' => 'pt.utama@ymail.com',
        ]);

        $res->assertRedirect(route('otp.verify.form', ['email' => 'admin.utel@tera.com']));

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) {
            return $mail->hasTo('pt.utama@ymail.com') && $mail->email === 'admin.utel@tera.com';
        });
    }
}
