<x-mail::message>
# Live Class segera dimulai

Halo {{ $recipientName }},

**{{ $payload['class_title'] ?? 'Live Class' }}** dijadwalkan mulai pada {{ $payload['starts_at'] ?? 'jadwal yang tercantum di portal' }}.

<x-mail::button :url="$payload['detail_url']">
Buka Detail Kelas
</x-mail::button>

Tombol di atas membuka halaman internal. Akses Join Now tetap diverifikasi server dan email ini tidak memuat link meeting mentah.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
