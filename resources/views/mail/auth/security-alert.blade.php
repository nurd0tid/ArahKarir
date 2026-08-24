<x-mail::message>
# Perubahan keamanan akun

Halo {{ $recipientName }},

{{ $type->value === 'password_changed' ? 'Password' : 'Alamat email' }} akunmu telah berubah pada {{ $payload['changed_at'] ?? 'waktu yang tercatat di sistem' }}.

Jika ini bukan tindakanmu, segera hubungi tim dukungan dan jangan membagikan kode, password, atau tautan keamanan apa pun.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
