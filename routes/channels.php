<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('leaderboard.{scope}.{publicId}', fn (User $user, string $scope, string $publicId): bool => $user->hasRole('Member') && in_array($scope, ['exam', 'season'], true) && strlen($publicId) === 26);
