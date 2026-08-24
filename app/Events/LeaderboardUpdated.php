<?php

namespace App\Events;

use App\Enums\LeaderboardScopeType;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class LeaderboardUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public LeaderboardScopeType $scope, public string $scopePublicId, public string $updatedAt) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('leaderboard.'.$this->scope->value.'.'.$this->scopePublicId)];
    }

    /** @return array<string, string> */
    public function broadcastWith(): array
    {
        return ['scope' => $this->scope->value, 'scope_id' => $this->scopePublicId, 'updated_at' => $this->updatedAt];
    }

    public function broadcastAs(): string
    {
        return 'leaderboard.updated';
    }
}
