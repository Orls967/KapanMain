<x-layouts::auth :title="__('Konfirmasi password')">
    <div class="flex flex-col gap-5">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-ink">KapanMain</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Konfirmasi password') }}</p>
        </div>

        <p class="text-xs text-muted text-center">
            {{ __('Ini adalah area aman aplikasi. Konfirmasi password Anda sebelum melanjutkan.') }}
        </p>

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if (\Laravel\Fortify\Features::canManagePasskeys())
            <x-passkey-verify
                options-route="passkey.confirm-options"
                submit-route="passkey.confirm"
                :label="__('Konfirmasi dengan kunci sandi')"
                :loading-label="__('Mengonfirmasi...')"
                :separator="__('Atau konfirmasi dengan password')"
            />
        @endif

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-4">
            @csrf

            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('Password')"
                viewable
            />

            <div class="pt-1">
                <flux:button variant="primary" type="submit" class="w-full font-medium" data-test="confirm-password-button">
                    {{ __('Konfirmasi') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>
