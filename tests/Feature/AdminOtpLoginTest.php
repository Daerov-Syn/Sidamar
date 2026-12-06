<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\Admin;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AdminOtpLoginTest extends TestCase
{
    public function test_public_navigation_hides_the_admin_portal_for_guests_and_staff(): void
    {
        $this->migrateServiceTables();

        $this->withSession(['otp_admin_id' => $this->admin->id])
            ->get(route('beranda'))->assertOk()->assertDontSeeText('Admin Portal');
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.login'))->assertOk();

        $this->actingAs($this->admin, 'admin')
            ->get(route('beranda'))->assertOk()->assertDontSeeText('Admin Portal')
            ->assertDontSee(route('admin.dashboard'));
    }

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => [
            'database/migrations/2024_01_01_000010_create_admins_table.php',
            'database/migrations/2024_01_01_000011_create_otps_table.php',
            'database/migrations/2026_11_02_032349_add_kode_to_otps_table.php',
        ]])->assertExitCode(0);

        config(['mail.default' => 'smtp']);
        $this->admin = Admin::create([
            'username' => 'admin1',
            'email' => 'sidamar.test@gmail.com',
            'password' => 'test-password',
        ]);
    }

    public function test_registered_admin_logs_in_with_the_code_sent_to_their_saved_email(): void
    {
        Mail::fake();
        $this->post(route('admin.login.post'), [
            'username' => $this->admin->username,
            'password' => 'test-password',
            'email' => 'different@example.com',
        ])->assertRedirectToRoute('admin.otp')->assertSessionHas('otp_admin_id', $this->admin->id);
        $this->assertGuest('admin');

        Mail::assertSent(OtpMail::class, $this->admin->email);
        Mail::assertSentCount(1);
        $message = Mail::sent(OtpMail::class)->sole();
        $this->assertMatchesRegularExpression('/^\d{6}$/D', $message->kode);
        $message->assertSeeInHtml($message->kode);
        $this->assertNull($this->admin->otps()->sole()->kode);
        $this->get(route('admin.otp'))->assertOk()->assertDontSeeText($message->kode);

        $this->post(route('admin.otp.verify'), ['kode' => $message->kode])
            ->assertRedirectToRoute('admin.dashboard')->assertSessionMissing('otp_admin_id');
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->assertDatabaseEmpty('otps');
    }

    public function test_invalid_password_does_not_send_an_email(): void
    {
        Mail::fake();
        $this->post(route('admin.login.post'), ['username' => 'admin1', 'password' => 'invalid'])
            ->assertSessionHasErrors('username')->assertSessionMissing('otp_admin_id');
        Mail::assertNothingSent();
        $this->assertDatabaseEmpty('otps');
    }

    public function test_mail_transport_failure_leaves_the_admin_at_login(): void
    {
        $pending = Mockery::mock(PendingMail::class);
        $pending->shouldReceive('send')->once()->andThrow(new TransportException('Connection failed'));
        Mail::shouldReceive('to')->once()->with($this->admin->email)->andReturn($pending);

        $this->from(route('admin.login'))->post(route('admin.login.post'), [
            'username' => 'admin1',
            'password' => 'test-password',
        ])->assertRedirectToRoute('admin.login')->assertSessionHasErrors('email')
            ->assertSessionMissing('otp_admin_id')->assertSessionMissing('dev_otp_code');
        $this->assertGuest('admin');
        $this->assertDatabaseEmpty('otps');
    }
}
