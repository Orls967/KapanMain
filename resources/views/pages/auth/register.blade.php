<x-layouts::auth :title="__('Daftar')">
    <div class="flex flex-col gap-5">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-ink">KapanMain</h1>
            <p class="mt-1 text-sm text-muted">Daftar akun baru</p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
            @csrf

            <!-- Nama -->
            <flux:input
                name="name"
                :label="__('Nama')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Nama lengkap')"
            />

            <!-- Email -->
            <flux:input
                name="email"
                :label="__('Email')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="nama@email.com"
            />

            <!-- Nomor telepon (opsional) -->
            <flux:input
                name="phone"
                :label="__('Nomor telepon (opsional)')"
                :value="old('phone')"
                type="tel"
                autocomplete="tel"
                placeholder="08xxxxxxxxxx"
            />

            <!-- Daftar sebagai -->
            <flux:select name="role" :label="__('Daftar sebagai')">
                <flux:select.option value="customer" :selected="old('role', 'customer') === 'customer'">{{ __('Pelanggan') }}</flux:select.option>
                <flux:select.option value="owner" :selected="old('role') === 'owner'">{{ __('Pemilik Lapangan') }}</flux:select.option>
            </flux:select>

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Konfirmasi password -->
            <flux:input
                name="password_confirmation"
                :label="__('Konfirmasi password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Konfirmasi password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="pt-1">
                <flux:button type="submit" variant="primary" class="w-full font-medium" data-test="register-user-button">
                    {{ __('Daftar') }}
                </flux:button>
            </div>

            <div class="text-center text-sm pt-2">
                <span class="text-muted">{{ __('Sudah punya akun?') }}</span>
                <a href="{{ route('login') }}" class="text-brand hover:underline font-medium ml-1" wire:navigate>
                    {{ __('Masuk') }}
                </a>
            </div>
        </form>
    </div>
</x-layouts::auth>
