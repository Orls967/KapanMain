<x-layouts::auth :title="__('Autentikasi dua faktor')">
    <div class="flex flex-col gap-5">
        <div
            class="relative w-full h-auto"
            x-cloak
            x-data="{
                showRecoveryInput: @js($errors->has('recovery_code')),
                code: '',
                recovery_code: '',
                focusOtp() {
                    this.$nextTick(() => this.$refs.otp?.querySelector('input')?.focus());
                },
                init() {
                    if (! this.showRecoveryInput) {
                        this.focusOtp();
                    }
                },
                toggleInput() {
                    this.showRecoveryInput = !this.showRecoveryInput;

                    this.code = '';
                    this.recovery_code = '';

                    $nextTick(() => {
                        this.showRecoveryInput
                            ? this.$refs.recovery_code?.focus()
                            : this.focusOtp();
                    });
                },
            }"
        >
            <div class="text-center mb-4">
                <h1 class="text-2xl font-bold text-ink">KapanMain</h1>
                <p class="mt-1 text-sm text-muted" x-show="!showRecoveryInput">{{ __('Kode autentikasi') }}</p>
                <p class="mt-1 text-sm text-muted" x-show="showRecoveryInput">{{ __('Kode pemulihan') }}</p>
            </div>

            <p class="text-xs text-muted text-center mb-4" x-show="!showRecoveryInput">
                {{ __('Masukkan kode autentikasi dari aplikasi autentikator di ponsel Anda.') }}
            </p>

            <p class="text-xs text-muted text-center mb-4" x-show="showRecoveryInput">
                {{ __('Konfirmasi akses ke akun Anda dengan memasukkan salah satu kode pemulihan darurat.') }}
            </p>

            <form method="POST" action="{{ route('two-factor.login.store') }}">
                @csrf

                <div class="space-y-4 text-center">
                    <div x-show="!showRecoveryInput">
                        <div class="flex items-center justify-center my-4" x-ref="otp">
                            <flux:otp
                                x-model="code"
                                length="6"
                                name="code"
                                label="{{ __('Kode OTP') }}"
                                label:sr-only
                                class="mx-auto"
                             />
                        </div>
                    </div>

                    <div x-show="showRecoveryInput">
                        <div class="my-4">
                            <flux:input
                                type="text"
                                name="recovery_code"
                                x-ref="recovery_code"
                                x-bind:required="showRecoveryInput"
                                autocomplete="one-time-code"
                                x-model="recovery_code"
                                :placeholder="__('Kode pemulihan')"
                            />
                        </div>

                        @error('recovery_code')
                            <flux:text color="red">
                                {{ $message }}
                            </flux:text>
                        @enderror
                    </div>

                    <flux:button
                        variant="primary"
                        type="submit"
                        class="w-full font-medium"
                    >
                        {{ __('Lanjutkan') }}
                    </flux:button>
                </div>

                <div class="mt-4 text-sm leading-5 text-center">
                    <span class="text-muted">{{ __('atau Anda dapat') }}</span>
                    <button type="button" class="ml-1 text-brand font-medium hover:underline cursor-pointer" @click="toggleInput()">
                        <span x-show="!showRecoveryInput">{{ __('masuk menggunakan kode pemulihan') }}</span>
                        <span x-show="showRecoveryInput">{{ __('masuk menggunakan kode autentikasi') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::auth>
