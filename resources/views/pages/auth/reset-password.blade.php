<x-layouts::auth :title="__('Reset password')">
    <div class="flex flex-col gap-5">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-ink">KapanMain</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Reset password') }}</p>
        </div>

        <p class="text-xs text-muted text-center">
            {{ __('Masukkan password baru Anda di bawah ini.') }}
        </p>

        <!-- Status Sesi -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
            @csrf

            <!-- Token -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <!-- Alamat Email -->
            <flux:input
                name="email"
                value="{{ request('email') }}"
                :label="__('Email')"
                type="email"
                required
                autocomplete="email"
            />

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

            <!-- Konfirmasi Password -->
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
                <flux:button type="submit" variant="primary" class="w-full font-medium" data-test="reset-password-button">
                    {{ __('Reset password') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>
