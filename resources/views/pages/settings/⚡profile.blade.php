<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pengaturan profil')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';
    public string $phone = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->phone = Auth::user()->phone ?? '';
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        $validated['phone'] = ($validated['phone'] ?? null) ?: null;

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profil berhasil diperbarui.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        if (Auth::user()->isRole('admin')) {
            return false;
        }

        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Pengaturan profil') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profil pengguna')" :subheading="__('Perbarui informasi akun, email, dan nomor telepon Anda.')">
        <form wire:submit="updateProfileInformation" class="my-4 w-full space-y-5">
            <flux:input wire:model="name" :label="__('Nama lengkap')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div class="mt-3 rounded-lg border border-line bg-page p-3">
                        <flux:text class="text-sm text-muted">
                            {{ __('Alamat email Anda belum diverifikasi.') }}

                            <flux:link class="text-sm font-semibold text-brand hover:text-brand-hover hover:underline cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Kirim ulang email verifikasi.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 text-sm font-medium text-field-text">
                                {{ __('Tautan verifikasi baru telah dikirim ke alamat email Anda.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            <flux:input wire:model="phone" :label="__('Nomor telepon (opsional)')" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" />

            <div class="flex items-center gap-4 pt-2">
                <flux:button variant="primary" type="submit" class="font-semibold" data-test="update-profile-button">
                    {{ __('Simpan perubahan') }}
                </flux:button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <div class="mt-8 border-t border-line pt-6">
                <livewire:pages::settings.delete-user-form />
            </div>
        @endif
    </x-pages::settings.layout>
</section>
