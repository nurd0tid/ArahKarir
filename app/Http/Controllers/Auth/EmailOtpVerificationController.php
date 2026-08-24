<?php

namespace App\Http\Controllers\Auth;

use App\Enums\EmailOtpFailure;
use App\Exceptions\EmailOtpException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyEmailOtpRequest;
use App\Models\User;
use App\Services\Auth\EmailOtpManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailOtpVerificationController extends Controller
{
    public function show(Request $request, EmailOtpManager $manager): View|RedirectResponse
    {
        $user = $this->user($request);

        if ($user->email_verified_at !== null) {
            return to_route('verification.otp.success');
        }

        return view('auth.verify-email-otp', [
            'challengeId' => $manager->currentChallengeId($user),
            'maskedEmail' => $this->maskEmail($user->email),
        ]);
    }

    public function verify(VerifyEmailOtpRequest $request, EmailOtpManager $manager): RedirectResponse
    {
        $user = $this->user($request);

        try {
            $manager->verify(
                $user,
                $request->string('challenge_id')->toString(),
                $request->string('otp')->toString(),
            );
        } catch (EmailOtpException $exception) {
            if ($exception->reason === EmailOtpFailure::AlreadyVerified) {
                return to_route('verification.otp.success');
            }

            return back()->withErrors(['otp' => $this->message($exception->reason)])->withInput();
        }

        $request->session()->regenerate();

        return to_route('verification.otp.success')->with('success', 'Email berhasil diverifikasi.');
    }

    public function resend(Request $request, EmailOtpManager $manager): RedirectResponse
    {
        $user = $this->user($request);

        try {
            $manager->issue($user, true);
        } catch (EmailOtpException $exception) {
            if ($exception->reason === EmailOtpFailure::AlreadyVerified) {
                return to_route('verification.otp.success');
            }

            return back()->withErrors(['resend' => $this->message($exception->reason)]);
        }

        return back()->with('success', 'Kode baru telah dikirim. Kode sebelumnya tidak berlaku lagi.');
    }

    public function success(Request $request): View|RedirectResponse
    {
        if ($this->user($request)->email_verified_at === null) {
            return to_route('verification.otp.show');
        }

        return view('auth.email-verified');
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function message(EmailOtpFailure $reason): string
    {
        return match ($reason) {
            EmailOtpFailure::Cooldown => 'Tunggu 60 detik sebelum meminta kode baru.',
            EmailOtpFailure::RateLimited => 'Batas pengiriman kode tercapai. Coba lagi dalam satu jam.',
            EmailOtpFailure::Expired => 'Kode sudah kedaluwarsa atau diganti. Minta kode baru.',
            EmailOtpFailure::Invalid => 'Kode verifikasi tidak sesuai.',
            EmailOtpFailure::AttemptsExceeded => 'Batas percobaan kode tercapai. Minta kode baru.',
            EmailOtpFailure::AlreadyVerified => 'Email sudah terverifikasi.',
        };
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.str_repeat('•', max(3, mb_strlen($local) - mb_strlen($visible))).'@'.$domain;
    }
}
