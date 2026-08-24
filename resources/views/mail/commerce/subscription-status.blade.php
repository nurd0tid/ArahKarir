<x-mail::message>
# {{ $type->value === 'subscription_activated' ? 'Paket belajar aktif' : 'Paket belajar segera berakhir' }}

Halo {{ $recipientName }},

Paket **{{ $payload['plan_name'] ?? 'ArahKarier' }}** {{ $type->value === 'subscription_activated' ? 'sudah aktif' : 'akan berakhir' }} pada **{{ $payload['ends_at'] ?? '—' }}**.

Hak akses selalu ditentukan oleh entitlement aktif pada server.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
