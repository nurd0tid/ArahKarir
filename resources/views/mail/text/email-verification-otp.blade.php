{{ config('site.brand') }} — Verifikasi email

Halo {{ $recipientName }},

Kode verifikasi: {{ $otp }}
Kode berlaku sampai {{ \Illuminate\Support\Carbon::parse($expiresAt)->timezone(config('app.timezone'))->translatedFormat('d M Y H.i T') }}.

Jangan bagikan kode ini kepada siapa pun. Jika kamu tidak mendaftar, abaikan email ini.

Layanan Konsumen: {{ url('/layanan-konsumen') }}
{{ config('site.brand') }}
