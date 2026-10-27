<x-layouts::auth :title="__('Lupa password')">
    <div class="flex flex-col gap-5">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-ink">KapanMain</h1>
            <p class="mt-1 text-sm text-muted">Lupa password</p>
        </div>

        <p class="text-xs text-muted text-center">
            {{ __('Masukkan email Anda untuk menerima tautan reset password.') }}
        </p>

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email')"
                type="email"
                required
                autofocus
                placeholder="nama@email.com"
            />

            <div class="pt-1">
                <flux:button variant="primary" type="submit" class="w-full font-medium" data-test="email-password-reset-link-button">
                    {{ __('Kirim tautan reset') }}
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
