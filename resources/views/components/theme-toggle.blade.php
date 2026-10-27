<button
    type="button"
    x-data="{
        theme: document.documentElement.getAttribute('data-theme') || localStorage.getItem('kapanmain_theme') || 'terang',
        toggle() {
            if (this.theme === 'terang') {
                this.theme = 'gelap';
            } else if (this.theme === 'gelap') {
                this.theme = 'sistem';
            } else {
                this.theme = 'terang';
            }
            window.__setTheme(this.theme);
        }
    }"
    x-on:kapanmain-theme-changed.window="theme = $event.detail.theme"
    x-on:click="toggle()"
    :title="theme === 'terang' ? 'Tema Terang (klik untuk ganti ke Gelap)' : (theme === 'gelap' ? 'Tema Gelap (klik untuk ganti ke Sistem)' : 'Tema Sistem (klik untuk ganti ke Terang)')"
    :aria-label="theme === 'terang' ? 'Tema Terang' : (theme === 'gelap' ? 'Tema Gelap' : 'Tema Sistem')"
    {{ $attributes->merge(['class' => 'inline-flex h-9 w-9 items-center justify-center rounded-lg text-white/90 hover:bg-white/10 hover:text-white transition-colors cursor-pointer']) }}
>
    <!-- Terang: Ikon Matahari -->
    <span x-show="theme === 'terang'">
        <flux:icon icon="sun" class="size-5 text-white" />
    </span>

    <!-- Gelap: Ikon Bulan -->
    <span x-show="theme === 'gelap'" style="display: none;">
        <flux:icon icon="moon" class="size-5 text-white" />
    </span>

    <!-- Sistem: Ikon Layar Komputer -->
    <span x-show="theme === 'sistem'" style="display: none;">
        <flux:icon icon="computer-desktop" class="size-5 text-white" />
    </span>
</button>
