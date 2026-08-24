<x-mail::message>
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Tautan aman untuk mengatur ulang password akun ArahKarir.</div>

# Atur ulang password

Halo {{ $recipientName }},

Kami menerima permintaan untuk mengatur ulang password akunmu. Tautan berikut hanya berlaku {{ $payload['expires_minutes'] ?? 60 }} menit.

<x-mail::button :url="$payload['action_url']" color="success">
Atur Ulang Password
</x-mail::button>

Jika tombol tidak bekerja, salin URL berikut ke browser:<br>
<span style="word-break:break-all">{{ $payload['action_url'] }}</span>

Jika kamu tidak meminta perubahan ini, abaikan email dan jangan bagikan tautannya kepada siapa pun.

Butuh bantuan? Hubungi tim dukungan melalui halaman layanan konsumen di situs ArahKarier.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
