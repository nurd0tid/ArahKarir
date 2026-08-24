<x-mail::message>
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Kode verifikasi ArahKarir berlaku terbatas dan hanya untuk akunmu.</div>

# Verifikasi emailmu

Halo {{ $recipientName }},

Gunakan kode berikut untuk memverifikasi email ArahKarier:

<x-mail::panel>
<div style="text-align:center;font-size:28px;font-weight:700;letter-spacing:8px">{{ $otp }}</div>
</x-mail::panel>

Kode ini berlaku sampai {{ \Illuminate\Support\Carbon::parse($expiresAt)->timezone(config('app.timezone'))->translatedFormat('d M Y H.i T') }} dan hanya dapat digunakan untuk akunmu. Abaikan email ini jika kamu tidak melakukan pendaftaran.

Jangan membagikan kode kepada siapa pun, termasuk pihak yang mengaku sebagai tim ArahKarier.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
