<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\ExpirePendingBookings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_customer_pages_and_availability_render(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([
            route('home'),
            route('packages.index'),
            route('packages.show', 'sakura-intimate'),
            route('gallery'),
            route('about'),
            route('faq'),
            route('contact'),
            route('cancellation-policy'),
            route('login'),
            route('register'),
            route('password.request'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $blockedDate = DB::table('blocked_dates')->value('date');
        $response = $this->getJson(route('availability', ['month' => substr($blockedDate, 0, 7)]));
        $response->assertOk();
        $this->assertContains($blockedDate, $response->json('unavailable_dates'));
    }

    public function test_authenticated_booking_and_account_pages_render(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $booking = $this->createBooking($user, $package, now()->addDays(120)->toDateString());
        Payment::create([
            'booking_id' => $booking->id,
            'type' => 'deposit',
            'amount' => 1000000,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk();
        $this->get(route('bookings.create'))->assertOk();
        $this->get(route('bookings.index'))->assertOk();
        $this->get(route('bookings.show', $booking))->assertOk();
        $this->get(route('payments.show', $booking))->assertOk();
    }

    public function test_customer_can_book_an_available_date_and_price_is_calculated_on_the_server(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $addon = Addon::query()->firstOrFail();
        $date = now()->addDays(120)->toDateString();

        $response = $this->actingAs($user)->post(
            route('bookings.store'),
            $this->bookingData($package, $date) + ['addons' => [$addon->id]],
        );

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('payments.show', $booking));
        $this->assertSame($addon->price, $booking->additional_cost);
        $this->assertSame($package->price + $addon->price, $booking->total_price);
        $this->assertSame($date, $booking->reserved_date);
        $this->assertSame('pending_payment', $booking->status);
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $booking->payment_deadline->timestamp, 2);
        $this->assertSame((int) ceil($booking->total_price * 0.3), $booking->payments()->firstOrFail()->amount);
        $this->assertDatabaseHas('booking_addons', [
            'booking_id' => $booking->id,
            'addon_id' => $addon->id,
            'unit_price' => $addon->price,
        ]);
    }

    public function test_a_date_cannot_be_booked_twice_or_when_it_is_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $date = now()->addDays(120)->toDateString();
        $payload = $this->bookingData($package, $date);

        $this->actingAs($user)->post(route('bookings.store'), $payload)->assertRedirect();
        $this->from(route('bookings.create'))
            ->actingAs($user)
            ->post(route('bookings.store'), $payload)
            ->assertSessionHasErrors('event_date');
        $this->assertDatabaseCount('bookings', 1);

        $blockedDate = DB::table('blocked_dates')->value('date');
        $this->from(route('bookings.create'))
            ->actingAs($user)
            ->post(route('bookings.store'), $this->bookingData($package, $blockedDate))
            ->assertSessionHasErrors('event_date');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_customer_can_upload_payment_proof_to_the_private_disk(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $booking = $this->createBooking($user, $package, now()->addDays(120)->toDateString());
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'deposit',
            'amount' => 1000000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->post(
            route('payments.upload', $booking),
            ['proof' => UploadedFile::fake()->create('transfer.pdf', 20, 'application/pdf')],
        );

        $response->assertRedirect(route('bookings.show', $booking));
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'deposit_paid']);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'submitted']);
        Storage::disk('local')->assertExists($payment->fresh()->proof_path);
    }

    public function test_expired_payment_releases_the_reserved_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $date = now()->addDays(120)->toDateString();
        $booking = $this->createBooking($user, $package, $date, [
            'payment_deadline' => now()->subMinute(),
        ]);

        $this->assertSame(1, app(ExpirePendingBookings::class)->handle());

        $booking->refresh();
        $this->assertSame('expired', $booking->status);
        $this->assertNull($booking->reserved_date);
    }

    private function bookingData(Package $package, string $date): array
    {
        return [
            'package_id' => $package->id,
            'event_date' => $date,
            'customer_name' => 'Test Customer',
            'customer_phone' => '081234567890',
            'customer_email' => 'customer@example.com',
            'customer_address' => 'Jakarta',
            'guest_count' => 100,
            'venue_address' => 'Gedung Serbaguna, Jakarta',
            'additional_cost' => 999999999,
            'terms' => '1',
        ];
    }

    private function createBooking(User $user, Package $package, string $date, array $overrides = []): Booking
    {
        return Booking::create([
            'booking_code' => 'DN-'.fake()->unique()->numerify('##########'),
            'user_id' => $user->id,
            'package_id' => $package->id,
            'event_date' => $date,
            'reserved_date' => $date,
            'customer_name' => $user->name,
            'customer_phone' => '081234567890',
            'customer_email' => $user->email,
            'customer_address' => 'Jakarta',
            'guest_count' => 100,
            'venue_address' => 'Jakarta',
            'additional_cost' => 0,
            'total_price' => $package->price,
            'status' => 'pending_payment',
            'payment_deadline' => now()->addHours(24),
            ...$overrides,
        ]);
    }
}
