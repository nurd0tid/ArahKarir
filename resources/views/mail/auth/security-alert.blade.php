<x-mail::message>
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Pemberitahuan keamanan penting untuk akun ArahKarir.</div>

# Perubahan keamanan akun

Halo {{ $recipientName }},

{{ $type->value === 'password_changed' ? 'Password' : 'Alamat email' }} akunmu telah berubah pada {{ $payload['changed_at'] ?? 'waktu yang tercatat di sistem' }}.

Jika ini bukan tindakanmu, segera hubungi tim dukungan dan jangan membagikan kode, password, atau tautan keamanan apa pun.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
