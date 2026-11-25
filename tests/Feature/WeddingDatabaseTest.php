<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WeddingDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_seeder_is_repeatable_and_creates_requested_samples(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('packages', 3);
        $this->assertDatabaseCount('package_features', 15);
        $this->assertDatabaseCount('addons', 24);
        $this->assertDatabaseCount('gallery', 6);
        $this->assertDatabaseCount('testimonials', 3);
        $this->assertDatabaseCount('blocked_dates', 5);
    }

    public function test_a_reserved_date_cannot_be_used_by_two_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create();
        $packageId = DB::table('packages')->value('id');
        $now = now();

        $booking = [
            'user_id' => $user->id,
            'package_id' => $packageId,
            'event_date' => '2027-12-01',
            'reserved_date' => '2027-12-01',
            'customer_name' => 'Test Customer',
            'customer_phone' => '081234567890',
            'customer_email' => 'customer@example.com',
            'customer_address' => 'Jakarta',
            'guest_count' => 100,
            'venue_address' => 'Jakarta',
            'additional_cost' => 0,
            'total_price' => 27500000,
            'status' => 'pending_payment',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        DB::table('bookings')->insert(['booking_code' => 'DIN-TEST-001', ...$booking]);

        $this->expectException(QueryException::class);

        DB::table('bookings')->insert(['booking_code' => 'DIN-TEST-002', ...$booking]);
    }
}
