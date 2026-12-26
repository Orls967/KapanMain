<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-5">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-ink">KapanMain</h1>
            <p class="mt-1 text-sm text-muted">Masuk ke akun Anda</p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        @if (\Laravel\Fortify\Features::canManagePasskeys())
            <x-passkey-verify />
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@email.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('Password')"
                viewable
            />

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Ingat saya')" :checked="old('remember')" />

            <div class="pt-1">
                <flux:button variant="primary" type="submit" class="w-full font-medium" data-test="login-button">
                    {{ __('Masuk') }}
                </flux:button>
            </div>

            <!-- Tautan Lupa password? di kiri dan Daftar akun baru di kanan -->
            <div class="flex items-center justify-between text-sm pt-2">
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-brand hover:underline" wire:navigate>
                        {{ __('Lupa password?') }}
                    </a>
                @else
                    <span></span>
                @endif

                <a href="{{ route('register') }}" class="text-brand hover:underline" wire:navigate>
                    {{ __('Daftar akun baru') }}
                </a>
            </div>
        </form>
    </div>
</x-layouts::auth>
