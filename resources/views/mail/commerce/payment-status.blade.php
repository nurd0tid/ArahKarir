<x-mail::message>
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Ringkasan status transaksi ArahKarir yang telah diverifikasi server.</div>

# {{ $type->value === 'payment_receipt' ? 'Bukti pembayaran' : 'Status pembayaran diperbarui' }}

Halo {{ $recipientName }},

Order **{{ $payload['order_public_id'] ?? '—' }}** berstatus **{{ $payload['status_label'] ?? 'Diproses' }}** dengan nilai **{{ $payload['amount_label'] ?? '—' }}**.

Aktivasi paket hanya mengikuti pembayaran yang telah diverifikasi server. Simpan email ini sebagai catatan transaksi.

<x-mail::button :url="route('member.transactions.index')" color="success">Lihat transaksi</x-mail::button>

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
