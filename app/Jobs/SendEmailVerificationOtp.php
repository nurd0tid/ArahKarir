<?php

namespace App\Jobs;

use App\Enums\EmailVerificationEventStatus;
use App\Mail\EmailVerificationOtpMail;
use App\Models\EmailVerificationEvent;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailVerificationOtp implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public int $uniqueFor = 600;

    public function __construct(
        public string $userPublicId,
        public string $challengeId,
        public string $encryptedOtp,
        public string $expiresAt,
    ) {
        $this->onQueue((string) config('auth_otp.queue'));
    }

    public function uniqueId(): string
    {
        return $this->challengeId;
    }

    public function handle(): void
    {
        $event = EmailVerificationEvent::query()
            ->where('public_id', $this->challengeId)
            ->whereIn('status', [
                EmailVerificationEventStatus::Pending->value,
                EmailVerificationEventStatus::Sent->value,
            ])
            ->first();

        if ($event === null || $event->expiresAt()->isPast()) {
            return;
        }

        $user = User::query()->where('public_id', $this->userPublicId)->first();

        if ($user === null || $user->email_verified_at !== null) {
            return;
        }

        Mail::to($user->email)->send(new EmailVerificationOtpMail(
            recipientName: $user->name,
            otp: Crypt::decryptString($this->encryptedOtp),
            expiresAt: $this->expiresAt,
        ));

        $event->forceFill([
            'status' => EmailVerificationEventStatus::Sent->value,
            'sent_at' => now(),
        ])->save();
    }

    public function failed(?Throwable $exception): void
    {
        EmailVerificationEvent::query()->where('public_id', $this->challengeId)->update([
            'status' => EmailVerificationEventStatus::DeliveryFailed->value,
            'updated_at' => now(),
        ]);
    }
}
