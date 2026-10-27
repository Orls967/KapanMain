<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Pengaturan tampilan')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Pengaturan tampilan') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Tampilan')" :subheading="__('Pilih tema tampilan yang Anda inginkan.')">
        <div
            x-data="{
                theme: document.documentElement.getAttribute('data-theme') || localStorage.getItem('kapanmain_theme') || 'terang',
                selectTheme(val) {
                    this.theme = val;
                    window.__setTheme(val);
                }
            }"
            x-on:kapanmain-theme-changed.window="theme = $event.detail.theme"
            class="space-y-4"
        >
            <flux:radio.group variant="segmented" x-model="theme" x-on:change="selectTheme(theme)">
                <flux:radio value="terang" icon="sun">{{ __('Terang') }}</flux:radio>
                <flux:radio value="gelap" icon="moon">{{ __('Gelap') }}</flux:radio>
                <flux:radio value="sistem" icon="computer-desktop">{{ __('Sistem') }}</flux:radio>
            </flux:radio.group>
        </div>
    </x-pages::settings.layout>
</section>
