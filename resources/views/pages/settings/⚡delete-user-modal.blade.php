<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        if (Auth::user()->isRole('admin')) {
            $this->addError('account', 'Akun admin tidak dapat dihapus.');

            return;
        }

        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        $user = Auth::user();

        if ($user->venues()->exists() || $user->bookings()->exists()) {
            $this->addError('account', 'Akun tidak dapat dihapus karena masih memiliki venue atau riwayat booking. Hubungi admin bila akun ingin dinonaktifkan.');

            return;
        }

        tap($user, $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Apakah Anda yakin ingin menghapus akun?') }}</flux:heading>

            <flux:subheading>
                {{ __('Setelah akun dihapus, semua data dan sumber daya di dalamnya akan dihapus permanen. Masukkan password Anda untuk mengonfirmasi bahwa Anda ingin menghapus akun secara permanen.') }}
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

        <flux:error name="account" />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Batal') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                {{ __('Hapus akun') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
