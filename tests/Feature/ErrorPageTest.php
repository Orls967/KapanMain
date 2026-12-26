<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function errorPages(): array
    {
        return [
            '403' => [403, 'Akses ditolak'],
            '404' => [404, 'Halaman tidak ditemukan'],
            '419' => [419, 'Sesi berakhir'],
            '500' => [500, 'Terjadi kesalahan'],
            '503' => [503, 'Sedang dalam pemeliharaan'],
        ];
    }

    #[DataProvider('errorPages')]
    public function test_error_page_is_indonesian_and_does_not_need_the_database(int $status, string $title): void
    {
        config(['app.debug' => false]);
        Route::get('uji-galat', fn () => $status === 500 ? throw new RuntimeException('rahasia') : abort($status));
        DB::shouldReceive('connection')->never();

        $this->get('uji-galat')
            ->assertStatus($status)
            ->assertSeeInOrder(['KapanMain', (string) $status, $title, 'Kembali ke beranda'])
            ->assertSee('href="'.url('/').'"', false)
            ->assertSee('id="error-theme-toggle"', false)
            ->assertSee('kapanmain_theme', false)
            ->assertDontSee('rahasia');
    }

    public function test_unknown_address_shows_the_not_found_page(): void
    {
        $this->get('alamat-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }
}
