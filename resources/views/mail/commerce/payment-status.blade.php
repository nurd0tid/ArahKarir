<x-mail::message>
# {{ $type->value === 'payment_receipt' ? 'Bukti pembayaran' : 'Status pembayaran diperbarui' }}

Halo {{ $recipientName }},

Order **{{ $payload['order_public_id'] ?? '—' }}** berstatus **{{ $payload['status_label'] ?? 'Diproses' }}** dengan nilai **{{ $payload['amount_label'] ?? '—' }}**.

Aktivasi paket hanya mengikuti pembayaran yang telah diverifikasi server. Simpan email ini sebagai catatan transaksi.

Terima kasih,<br>
{{ config('site.brand') }}
</x-mail::message>
