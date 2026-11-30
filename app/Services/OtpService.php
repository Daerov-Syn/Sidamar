<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\Admin;
use App\Models\Otp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class OtpService
{
    public const EXPIRY_MINUTES = 5;
    public const MAX_ATTEMPTS   = 5;

    /**
     * Buat OTP, simpan sebagai hash, dan kirim via email.
     * Catatan: kode OTP tidak disimpan dalam plaintext.
     */
    public function kirimOtp(Admin $admin): void
    {
        $deliveryError = ['email' => 'Kode verifikasi belum dapat dikirim. Silakan coba lagi atau hubungi administrator.'];
        $mailer = config('mail.default');
        if (in_array(config("mail.mailers.{$mailer}.transport"), ['array', 'log'], true)) {
            throw ValidationException::withMessages($deliveryError);
        }

        DB::transaction(function () use ($admin, $deliveryError): void {
            $recipient = Admin::query()->lockForUpdate()->findOrFail($admin->id);
            $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $recipient->otps()->delete();
            $recipient->otps()->create([
                'kode_hash' => Hash::make($kode),
                'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
                'attempts' => 0,
            ]);

            try {
                Mail::to($recipient->email)->send(new OtpMail($kode, $recipient->username));
            } catch (Throwable $exception) {
                Log::error('Pengiriman email OTP gagal.', ['admin_id' => $recipient->id, 'exception_type' => $exception::class]);

                throw ValidationException::withMessages($deliveryError);
            }
        });
    }

    /**
     * Verifikasi kode OTP yang dimasukkan admin.
     *
     * @return array{valid: bool, pesan: string}
     */
    public function verifikasiOtp(Admin $admin, string $kode): array
    {
        $otp = Otp::where('admin_id', $admin->id)->latest()->first();

        if (! $otp) {
            return ['valid' => false, 'pesan' => 'Tidak ada OTP aktif. Silakan login ulang.'];
        }

        if ($otp->hasExceededAttempts()) {
            return ['valid' => false, 'pesan' => 'Terlalu banyak percobaan. Silakan login ulang.'];
        }

        if ($otp->isExpired()) {
            $otp->delete();
            return ['valid' => false, 'pesan' => 'OTP sudah kedaluwarsa. Silakan login ulang.'];
        }

        // Tambah percobaan
        $otp->increment('attempts');

        if (! Hash::check($kode, $otp->kode_hash)) {
            $sisa = self::MAX_ATTEMPTS - $otp->attempts;
            return [
                'valid' => false,
                'pesan' => "Kode OTP salah. Sisa percobaan: {$sisa}.",
            ];
        }

        $otp->delete();
        return ['valid' => true, 'pesan' => 'OTP valid.'];
    }
}
