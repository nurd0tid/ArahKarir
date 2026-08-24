<?php

namespace App\Services\Notifications;

use App\Enums\TransactionalMailType;
use App\Jobs\SendTransactionalMail;
use App\Models\NotificationDelivery;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

final class TransactionalMailDispatcher
{
    /** @param array<string, scalar|null> $payload */
    public function dispatch(User $user, TransactionalMailType $type, string $idempotencyKey, array $payload, ?CarbonInterface $notBefore = null): NotificationDelivery
    {
        $this->assertSafePayload($type, $payload);
        $delivery = NotificationDelivery::query()->createOrFirst(
            ['idempotency_key' => $idempotencyKey],
            ['user_id' => $user->getKey(), 'event_type' => $type, 'channel' => 'email', 'template_key' => $type->template(), 'recipient_hash' => hash('sha256', mb_strtolower((string) $user->email)), 'status' => 'pending', 'attempts' => 0, 'not_before' => $notBefore],
        );
        if ($delivery->wasRecentlyCreated) {
            $encryptedPayload = Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
            $pending = SendTransactionalMail::dispatch($delivery->public_id, $encryptedPayload)->afterCommit();
            if ($notBefore !== null && $notBefore->isFuture()) {
                $pending->delay($notBefore);
            }
        }

        return $delivery;
    }

    /** @param array<string, scalar|null> $payload */
    private function assertSafePayload(TransactionalMailType $type, array $payload): void
    {
        $forbidden = ['password', 'secret', 'otp', 'join_url', 'authorization'];
        foreach (array_keys($payload) as $key) {
            $normalized = mb_strtolower((string) $key);
            if (collect($forbidden)->contains(fn (string $word): bool => str_contains($normalized, $word))) {
                throw new InvalidArgumentException('Sensitive notification payload key is forbidden.');
            }
        }
        if (array_key_exists('action_url', $payload) && $type !== TransactionalMailType::PasswordReset) {
            throw new InvalidArgumentException('Action URL is only allowed for password reset mail.');
        }
    }
}
