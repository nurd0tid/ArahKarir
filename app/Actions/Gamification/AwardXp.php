<?php

namespace App\Actions\Gamification;

use App\Data\Gamification\AwardedXp;
use App\Enums\XpEventType;
use App\Enums\XpSourceType;
use App\Exceptions\GamificationException;
use App\Models\Season;
use App\Models\User;
use App\Models\XpLedgerEntry;
use Illuminate\Support\Facades\DB;

final readonly class AwardXp
{
    /** @param array<string, scalar|null> $safeMetadata */
    public function execute(User $user, XpEventType $event, XpSourceType $source, ?int $sourceId, int $points, string $idempotencyKey, ?Season $season = null, array $safeMetadata = []): AwardedXp
    {
        if ($points === 0 || $idempotencyKey === '' || strlen($idempotencyKey) > 160) {
            throw new GamificationException('XP event tidak valid.');
        }

        return DB::transaction(function () use ($user, $event, $source, $sourceId, $points, $idempotencyKey, $season, $safeMetadata): AwardedXp {
            $entry = XpLedgerEntry::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($entry instanceof XpLedgerEntry) {
                if (! $this->matches($entry, $user, $event, $source, $sourceId, $points)) {
                    throw new GamificationException('Idempotency key XP telah digunakan oleh event berbeda.');
                }

                return new AwardedXp($entry, true);
            }

            $entry = XpLedgerEntry::query()->createOrFirst(
                ['idempotency_key' => $idempotencyKey],
                ['user_id' => $user->getKey(), 'season_id' => $season?->getKey(), 'event_type' => $event, 'source_type' => $source, 'source_id' => $sourceId, 'points' => $points, 'safe_metadata' => $safeMetadata, 'created_at' => now()],
            );
            if (! $entry->wasRecentlyCreated && ! $this->matches($entry, $user, $event, $source, $sourceId, $points)) {
                throw new GamificationException('Idempotency key XP telah digunakan oleh event berbeda.');
            }

            return new AwardedXp($entry, ! $entry->wasRecentlyCreated);
        }, attempts: 3);
    }

    private function matches(XpLedgerEntry $entry, User $user, XpEventType $event, XpSourceType $source, ?int $sourceId, int $points): bool
    {
        $rawSourceId = $entry->getRawOriginal('source_id');

        return (int) $entry->getRawOriginal('user_id') === (int) $user->getKey()
            && $entry->getRawOriginal('event_type') === $event->value
            && $entry->getRawOriginal('source_type') === $source->value
            && ($rawSourceId === null ? null : (int) $rawSourceId) === $sourceId
            && (int) $entry->getRawOriginal('points') === $points;
    }
}
