<x-mail::message>
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Pengingat jadwal Live Class ArahKarir dan akses aman melalui portal.</div>

# Live Class segera dimulai

Halo {{ $recipientName }},

**{{ $payload['class_title'] ?? 'Live Class' }}** dijadwalkan mulai pada {{ $payload['starts_at'] ?? 'jadwal yang tercantum di portal' }}.

<x-mail::button :url="$payload['detail_url']" color="success">
Buka Detail Kelas
</x-mail::button>

Jika tombol tidak bekerja, buka:<br>
<span style="word-break:break-all">{{ $payload['detail_url'] }}</span>

Tombol di atas membuka halaman internal. Akses Join Now tetap diverifikasi server dan email ini tidak memuat link meeting mentah.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
