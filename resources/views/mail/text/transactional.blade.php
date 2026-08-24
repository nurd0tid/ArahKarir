{{ config('site.brand') }} — {{ $type->subject() }}

Halo {{ $recipientName }},

@switch($type)
@case(\App\Enums\TransactionalMailType::PasswordReset)
Kami menerima permintaan pengaturan ulang password. Tautan berlaku {{ $payload['expires_minutes'] ?? 60 }} menit.
Atur ulang password: {{ $payload['action_url'] }}
Jika bukan kamu yang meminta, abaikan email ini.
@break
@case(\App\Enums\TransactionalMailType::PasswordChanged)
Password akunmu berubah pada {{ $payload['changed_at'] ?? 'waktu yang tercatat di sistem' }}. Jika bukan tindakanmu, segera hubungi tim dukungan.
@break
@case(\App\Enums\TransactionalMailType::EmailChanged)
Alamat email akunmu berubah pada {{ $payload['changed_at'] ?? 'waktu yang tercatat di sistem' }}. Jika bukan tindakanmu, segera hubungi tim dukungan.
@break
@case(\App\Enums\TransactionalMailType::PaymentReceipt)
Order {{ $payload['order_public_id'] ?? '—' }} berstatus {{ $payload['status_label'] ?? 'Diproses' }} dengan nilai {{ $payload['amount_label'] ?? '—' }}.
@break
@case(\App\Enums\TransactionalMailType::PaymentStatus)
Status order {{ $payload['order_public_id'] ?? '—' }} diperbarui menjadi {{ $payload['status_label'] ?? 'Diproses' }}. Nilai: {{ $payload['amount_label'] ?? '—' }}.
@break
@case(\App\Enums\TransactionalMailType::SubscriptionActivated)
Paket {{ $payload['plan_name'] ?? 'ArahKarir' }} aktif sampai {{ $payload['ends_at'] ?? '—' }}.
@break
@case(\App\Enums\TransactionalMailType::SubscriptionExpiring)
Paket {{ $payload['plan_name'] ?? 'ArahKarir' }} akan berakhir pada {{ $payload['ends_at'] ?? '—' }}.
@break
@case(\App\Enums\TransactionalMailType::LiveClassReminder)
{{ $payload['class_title'] ?? 'Live Class' }} dimulai pada {{ $payload['starts_at'] ?? 'jadwal di portal' }}.
Buka detail kelas: {{ $payload['detail_url'] }}
@break
@endswitch

Layanan Konsumen: {{ url('/layanan-konsumen') }}
{{ config('site.brand') }}
