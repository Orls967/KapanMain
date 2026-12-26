<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentsMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_midtrans_migration_keeps_old_rows_and_can_be_rolled_back(): void
    {
        $migration = require database_path('migrations/2026_12_26_180000_add_midtrans_columns_to_payments_table.php');
        $booking = app(BookingService::class)->create(
            User::factory()->create(['role' => 'customer']),
            Court::factory()->create(),
            now()->addDay()->toDateString(),
            10,
            11,
        );
        $row = ['booking_id' => $booking->id, 'amount' => 75000, 'created_at' => now(), 'updated_at' => now()];

        DB::table('payments')->insert([
            [...$row, 'method' => 'ewallet', 'status' => 'verified'],
            [...$row, 'method' => 'midtrans', 'status' => 'verified'],
            [...$row, 'method' => 'midtrans', 'status' => 'expired'],
        ]);

        $migration->down();

        $this->assertFalse(Schema::hasColumns('payments', ['order_id']));
        $this->assertFalse(Schema::hasColumns('payments', ['paid_at']));
        $this->assertSame(
            ['ewallet:verified', 'transfer:verified', 'transfer:rejected'],
            DB::table('payments')->orderBy('id')->get()->map(fn ($p) => "{$p->method}:{$p->status}")->all(),
        );
        $before = DB::table('payments')->orderBy('id')->get()->map(fn ($p) => (array) $p)->all();

        $migration->up();

        $after = DB::table('payments')->orderBy('id')->get()
            ->map(fn ($p) => array_intersect_key((array) $p, $before[0]))
            ->all();
        $this->assertEquals($before, $after);
        $this->assertTrue(Schema::hasColumns('payments', ['order_id', 'snap_redirect_url', 'payment_type', 'paid_at']));
    }
}
