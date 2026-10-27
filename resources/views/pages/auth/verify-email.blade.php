<x-layouts::auth :title="__('Verifikasi email')">
    <div class="flex flex-col gap-5">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-ink">KapanMain</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Verifikasi email') }}</p>
        </div>

        <p class="text-xs text-muted text-center">
            {{ __('Verifikasi alamat email Anda dengan mengeklik tautan yang baru saja kami kirimkan ke email Anda.') }}
        </p>

        @if (session('status') == 'verification-link-sent')
            <div class="rounded-lg border border-line bg-page p-3 text-center">
                <flux:text class="text-sm font-medium text-field-text">
                    {{ __('Tautan verifikasi baru telah dikirimkan ke alamat email yang Anda berikan saat registrasi.') }}
                </flux:text>
            </div>
        @endif

        <div class="flex flex-col items-center justify-between space-y-3 pt-2">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full">
                @csrf
                <flux:button type="submit" variant="primary" class="w-full font-medium">
                    {{ __('Kirim ulang email verifikasi') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <flux:button variant="ghost" type="submit" class="w-full text-sm cursor-pointer text-danger" data-test="logout-button">
                    {{ __('Keluar') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
