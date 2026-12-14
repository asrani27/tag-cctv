<form method="POST" action="{{ $action }}">
    @csrf
    @unless ($method === 'POST')
        @method($method)
    @endunless

    <x-card title="Informasi Akun RT" subtitle="Akun RT dapat login dan menginput data usulan untuk wilayah kelurahan Anda">
        <div class="space-y-4">
            <x-input
                name="name"
                label="Nama Lengkap"
                placeholder="Contoh: Ketua RT 05 Pemurus Dalam"
                :value="old('name', $rtUser?->name)"
                required
            />

            <x-input
                type="email"
                name="email"
                label="Alamat Email (Login)"
                placeholder="rt05@banjarmasinkota.go.id"
                :value="old('email', $rtUser?->email)"
                required
            />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input
                    type="password"
                    name="password"
                    :label="$rtUser ? 'Password Baru (Opsional)' : 'Password'"
                    placeholder="Minimal 8 karakter"
                    :required="! $rtUser"
                    :helper="$rtUser ? 'Kosongkan jika tidak ingin mengubah password.' : null"
                />

                <x-input
                    type="password"
                    name="password_confirmation"
                    label="Konfirmasi Password"
                    placeholder="Ulangi password"
                    :required="! $rtUser"
                />
            </div>

            <div class="flex items-center pt-2">
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="sr-only peer" @checked(old('is_active', $rtUser ? ($rtUser->is_active ? '1' : '0') : '1') == '1')>
                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none ring-2 ring-transparent peer-focus:ring-emerald-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                    <span class="ml-3 text-xs font-medium text-slate-700">Akun Aktif</span>
                </label>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex items-center justify-end gap-3">
                <x-button variant="outline" size="sm" :href="route('rt-users.index')">
                    Batal
                </x-button>
                <x-button type="submit" variant="primary" size="sm">
                    {{ $submitLabel }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-card>
</form>
