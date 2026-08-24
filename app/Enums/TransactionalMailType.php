<?php

namespace App\Enums;

enum TransactionalMailType: string
{
    case PasswordReset = 'password_reset';
    case PasswordChanged = 'password_changed';
    case EmailChanged = 'email_changed';
    case PaymentReceipt = 'payment_receipt';
    case PaymentStatus = 'payment_status';
    case SubscriptionActivated = 'subscription_activated';
    case SubscriptionExpiring = 'subscription_expiring';
    case LiveClassReminder = 'live_class_reminder';

    public function subject(): string
    {
        return match ($this) {
            self::PasswordReset => 'Atur ulang password ArahKarier',
            self::PasswordChanged => 'Password akunmu telah berubah',
            self::EmailChanged => 'Email akunmu telah berubah',
            self::PaymentReceipt => 'Bukti pembayaran ArahKarier',
            self::PaymentStatus => 'Pembaruan status pembayaran',
            self::SubscriptionActivated => 'Paket belajarmu sudah aktif',
            self::SubscriptionExpiring => 'Paket belajarmu segera berakhir',
            self::LiveClassReminder => 'Pengingat Live Class ArahKarier',
        };
    }

    public function template(): string
    {
        return match ($this) {
            self::PasswordReset => 'mail.auth.password-reset',
            self::PasswordChanged, self::EmailChanged => 'mail.auth.security-alert',
            self::PaymentReceipt, self::PaymentStatus => 'mail.commerce.payment-status',
            self::SubscriptionActivated, self::SubscriptionExpiring => 'mail.commerce.subscription-status',
            self::LiveClassReminder => 'mail.learning.live-class-reminder',
        };
    }
}
