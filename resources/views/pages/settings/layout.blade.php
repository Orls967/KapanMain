<div class="flex items-start max-md:flex-col gap-6">
    <div class="w-full md:w-[220px] shrink-0">
        <div class="rounded-xl border border-line bg-card p-3 shadow-none">
            <flux:navlist aria-label="{{ __('Pengaturan') }}">
                <flux:navlist.item :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate>{{ __('Profil') }}</flux:navlist.item>
                <flux:navlist.item :href="route('security.edit')" :current="request()->routeIs('security.edit')" wire:navigate>{{ __('Keamanan') }}</flux:navlist.item>
                <flux:navlist.item :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')" wire:navigate>{{ __('Tampilan') }}</flux:navlist.item>
            </flux:navlist>
        </div>
    </div>

    <div class="flex-1 self-stretch">
        <div class="rounded-xl border border-line bg-card p-6 sm:p-8 shadow-none text-ink">
            <h1 class="text-xl font-bold text-ink">{{ $heading ?? '' }}</h1>
            <p class="text-sm text-muted mt-1">{{ $subheading ?? '' }}</p>

            <div class="mt-6 w-full max-w-lg">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
