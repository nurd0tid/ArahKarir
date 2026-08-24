@props(['user', 'roles', 'search' => ''])

<details {{ $attributes->class(['group max-w-xl rounded-xl border border-slate-200 bg-slate-50 p-3']) }}>
    <summary class="min-h-11 cursor-pointer list-none py-2 font-semibold text-brand-800">Atur role <span aria-hidden="true">›</span></summary>
    <form method="POST" action="{{ route('admin.access.users.role.update', $user) }}" class="mt-3 grid gap-3" data-loading-form>
        @csrf @method('PUT')
        <input type="hidden" name="search" value="{{ $search }}">
        <label><span class="mb-1 block font-semibold text-slate-700">Role baru</span><select name="role" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3">@foreach ($roles as $role)<option value="{{ $role->value }}" @selected($user->hasRole($role->value))>{{ $role->label() }}</option>@endforeach</select></label>
        <label><span class="mb-1 block font-semibold text-slate-700">Alasan audit</span><textarea name="reason" rows="2" required minlength="10" maxlength="500" class="w-full rounded-xl border border-slate-300 px-3 py-2" placeholder="Jelaskan kebutuhan perubahan akses."></textarea></label>
        <label><span class="mb-1 block font-semibold text-slate-700">Password Anda saat ini</span><input name="current_password" type="password" required autocomplete="current-password" class="min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
        <x-ui.confirm-action
            type="submit"
            title="Ubah role {{ $user->name }}?"
            description="Akses pengguna berubah setelah konfirmasi dan peristiwa ini dicatat untuk audit."
            confirm-text="Ya, ubah role"
            tone="danger"
            data-loading-button
        ><span data-idle-label>Ubah role</span><span data-loading-label class="hidden">Memproses…</span></x-ui.confirm-action>
    </form>
</details>
