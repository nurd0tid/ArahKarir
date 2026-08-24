<x-mail::message>
# Atur ulang password

Halo {{ $recipientName }},

Kami menerima permintaan untuk mengatur ulang password akunmu. Tautan berikut hanya berlaku {{ $payload['expires_minutes'] ?? 60 }} menit.

<x-mail::button :url="$payload['action_url']">
Atur Ulang Password
</x-mail::button>

Jika kamu tidak meminta perubahan ini, abaikan email dan jangan bagikan tautannya kepada siapa pun.

Butuh bantuan? Hubungi tim dukungan melalui halaman layanan konsumen di situs ArahKarier.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
