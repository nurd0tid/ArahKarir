<?php

namespace App\Jobs;

use App\Mail\TransactionalMail;
use App\Models\NotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class SendTransactionalMail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 300, 900];

    public int $uniqueFor = 3600;

    public function __construct(public string $deliveryPublicId, public string $encryptedPayload)
    {
        $this->onQueue((string) config('notifications.transactional_queue', 'critical-mail'));
    }

    public function uniqueId(): string
    {
        return $this->deliveryPublicId;
    }

    public function handle(): void
    {
        $delivery = NotificationDelivery::query()->where('public_id', $this->deliveryPublicId)->with('user')->first();
        if (! $delivery instanceof NotificationDelivery || in_array($delivery->statusValue(), ['sent', 'skipped'], true)) {
            return;
        }
        $notBefore = $delivery->notBefore();
        if ($notBefore?->isFuture()) {
            $this->release(max(1, (int) ceil($notBefore->diffInSeconds(now()))));

            return;
        }
        $user = $delivery->user;

        /** @var array<string, scalar|null> $payload */
        $payload = json_decode(Crypt::decryptString($this->encryptedPayload), true, flags: JSON_THROW_ON_ERROR);
        $delivery->forceFill(['status' => 'processing', 'attempts' => $delivery->attempts + 1, 'last_error_code' => null])->save();
        Mail::to($user->email)->send(new TransactionalMail($delivery->eventType(), $user->name, $payload));
        $delivery->forceFill(['status' => 'sent', 'sent_at' => now(), 'failed_at' => null])->save();
    }

    public function failed(?Throwable $exception): void
    {
        NotificationDelivery::query()->where('public_id', $this->deliveryPublicId)->update(['status' => 'failed', 'failed_at' => now(), 'last_error_code' => $exception === null ? 'UNKNOWN' : class_basename($exception), 'updated_at' => now()]);
    }
}
