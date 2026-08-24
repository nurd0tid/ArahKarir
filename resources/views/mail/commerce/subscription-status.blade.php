<x-mail::message>
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Informasi masa aktif paket belajar ArahKarir.</div>

# {{ $type->value === 'subscription_activated' ? 'Paket belajar aktif' : 'Paket belajar segera berakhir' }}

Halo {{ $recipientName }},

Paket **{{ $payload['plan_name'] ?? 'ArahKarier' }}** {{ $type->value === 'subscription_activated' ? 'sudah aktif' : 'akan berakhir' }} pada **{{ $payload['ends_at'] ?? '—' }}**.

Hak akses selalu ditentukan oleh entitlement aktif pada server.

<x-mail::button :url="route('member.packages.index')" color="success">Lihat paket belajar</x-mail::button>

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
