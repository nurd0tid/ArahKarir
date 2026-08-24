<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\TransactionalMailType;
use App\Services\Notifications\TransactionalMailDispatcher;
use App\Services\Rbac\LastSuperadminGuard;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            $user->public_id ??= (string) Str::ulid();
        });
        static::updating(function (self $user): void {
            if ($user->isDirty('account_status')) {
                app(LastSuperadminGuard::class)->assertMayChangeAccountStatus($user);
            }
        });
        static::deleting(function (self $user): void {
            app(LastSuperadminGuard::class)->assertMayDelete($user);
        });
    }

    /** @return HasOne<MemberProfile, $this> */
    public function memberProfile(): HasOne
    {
        return $this->hasOne(MemberProfile::class);
    }

    /** @return HasOne<UserSeasonPreference, $this> */
    public function seasonPreference(): HasOne
    {
        return $this->hasOne(UserSeasonPreference::class);
    }

    /** @return HasMany<LegalConsent, $this> */
    public function legalConsents(): HasMany
    {
        return $this->hasMany(LegalConsent::class);
    }

    /** @return HasMany<EmailVerificationEvent, $this> */
    public function emailVerificationEvents(): HasMany
    {
        return $this->hasMany(EmailVerificationEvent::class);
    }

    /** @return HasMany<UserSession, $this> */
    public function userSessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    /** @return HasMany<LoginChallenge, $this> */
    public function loginChallenges(): HasMany
    {
        return $this->hasMany(LoginChallenge::class);
    }

    /** @return HasMany<SecurityEvent, $this> */
    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** @return HasMany<EntitlementGrant, $this> */
    public function entitlementGrants(): HasMany
    {
        return $this->hasMany(EntitlementGrant::class);
    }

    /** @return HasMany<XpLedgerEntry, $this> */
    public function xpLedgerEntries(): HasMany
    {
        return $this->hasMany(XpLedgerEntry::class);
    }

    /** @return HasMany<NotificationDelivery, $this> */
    public function notificationDeliveries(): HasMany
    {
        return $this->hasMany(NotificationDelivery::class);
    }

    /** @return HasMany<SupportTicket, $this> */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    /** @return HasMany<MemberStageProgression, $this> */
    public function memberStageProgressions(): HasMany
    {
        return $this->hasMany(MemberStageProgression::class);
    }

    /** @return HasMany<LearningGroupJoinEvent, $this> */
    public function learningGroupJoinEvents(): HasMany
    {
        return $this->hasMany(LearningGroupJoinEvent::class);
    }

    /** @return HasMany<LiveClass, $this> */
    public function mentoredLiveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class, 'mentor_user_id');
    }

    public function hasActiveAccount(): bool
    {
        return $this->getRawOriginal('account_status') === AccountStatus::Active->value;
    }

    public function sendPasswordResetNotification($token): void
    {
        $actionUrl = route('password.reset', [
            'token' => $token,
            'email' => $this->email,
        ]);

        app(TransactionalMailDispatcher::class)->dispatch(
            $this,
            TransactionalMailType::PasswordReset,
            'password-reset:'.$this->public_id.':'.hash('sha256', (string) $token),
            [
                'action_url' => $actionUrl,
                'expires_minutes' => (int) config('auth.passwords.users.expire', 60),
            ],
        );
    }

    /**
     * Guard before trait-level deleting listeners can detach role pivots.
     */
    public function delete(): ?bool
    {
        app(LastSuperadminGuard::class)->assertMayDelete($this);

        return parent::delete();
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'account_status' => AccountStatus::class,
            'password' => 'hashed',
        ];
    }
}
