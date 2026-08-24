@props(['user'])

<details {{ $attributes->merge(['class' => 'mt-3 rounded-xl border border-amber-200 bg-amber-50']) }}>
    <summary class="min-h-11 cursor-pointer content-center px-3 text-xs font-black text-amber-900">Reset password privileged</summary>
    <form method="POST" action="{{ route('admin.access.users.password-reset', $user) }}" class="space-y-3 border-t border-amber-200 p-3" data-loading-form>
        @csrf
        <label class="block"><span class="text-xs font-bold text-slate-700">Password operator</span><input type="password" name="current_password" required autocomplete="current-password" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm"></label>
        <label class="block"><span class="text-xs font-bold text-slate-700">Alasan audit</span><textarea name="reason" required minlength="10" maxlength="500" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: permintaan pemilik akun melalui tiket internal"></textarea></label>
        <x-ui.button type="submit" variant="secondary" class="w-full" data-loading-button><span data-idle-label>Kirim tautan reset</span><span class="hidden" data-loading-label>Mengirim…</span></x-ui.button>
    </form>
</details>
