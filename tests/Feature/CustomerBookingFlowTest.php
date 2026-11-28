<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\CartItem;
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
        $this->get(route('packages.show', 'sakura-intimate'))
            ->assertOk()
            ->assertSeeText('Paket belum tersedia untuk booking');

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
        $this->get(route('cart.index'))->assertOk();
        $this->get(route('bookings.create'))
            ->assertOk()
            ->assertSeeText('Pilih layanan tambahan')
            ->assertSeeText('Dekorasi')
            ->assertSeeText('Fotografi & dokumentasi')
            ->assertSeeText('Semua layanan di bawah ini opsional')
            ->assertSeeText('lanjut tanpa memilih apa pun');
        $this->get(route('bookings.index'))->assertOk();
        $this->get(route('bookings.show', $booking))->assertOk();
        $this->get(route('payments.show', $booking))->assertOk();
    }

    public function test_customer_can_submit_multiple_cart_items_for_vendor_approval_without_payment_or_date_reservation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $secondPackage = Package::query()->where('slug', 'amara-classic')->firstOrFail();
        $vendor = User::factory()->vendor()->create();
        $package->update(['vendor_id' => $vendor->id]);
        $secondPackage->update(['vendor_id' => $vendor->id]);
        $addons = Addon::query()->get();
        $additionalCost = $addons->sum('price');
        $firstDate = now()->addDays(120)->toDateString();
        $secondDate = now()->addDays(121)->toDateString();

        $this->actingAs($user)
            ->post(route('cart.items.store'), $this->bookingData($package, $firstDate) + ['addons' => $addons->pluck('id')->all()])
            ->assertRedirect(route('cart.index'));
        $this->post(route('cart.items.store'), $this->bookingData($secondPackage, $secondDate))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('cart_items', 2);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('payments', 0);
        $firstCartItem = CartItem::query()->whereDate('event_date', $firstDate)->firstOrFail();
        $secondCartItem = CartItem::query()->whereDate('event_date', $secondDate)->firstOrFail();
        $this->assertSame($additionalCost, $firstCartItem->additional_cost);
        $this->assertSame($package->price + $additionalCost, $firstCartItem->total_price);
        $this->assertSame(0, $secondCartItem->additional_cost);
        $this->assertSame($secondPackage->price, $secondCartItem->total_price);

        $this->post(route('cart.submit'), ['terms' => '1'])
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('bookings', 2);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('booking_addons', $addons->count());
        $this->assertDatabaseHas('booking_addons', [
            'booking_id' => Booking::query()->whereDate('event_date', $firstDate)->value('id'),
            'addon_id' => $addons->firstWhere('category', 'decoration')->id,
        ]);
        foreach (Booking::query()->get() as $booking) {
            $this->assertSame($vendor->id, $booking->vendor_id);
            $this->assertSame('pending_vendor_approval', $booking->status);
            $this->assertNull($booking->reserved_date);
            $this->assertNull($booking->payment_deadline);
        }
    }

    public function test_customer_can_send_a_cart_item_without_optional_addons_after_accepting_terms(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => User::factory()->vendor()->create()->id]);
        $date = now()->addDays(120)->toDateString();

        $this->actingAs($user)
            ->post(route('cart.items.store'), $this->bookingData($package, $date))
            ->assertRedirect(route('cart.index'));
        $this->post(route('cart.submit'))
            ->assertSessionHasErrors('terms');
        $this->assertDatabaseCount('bookings', 0);

        $this->post(route('cart.submit'), ['terms' => '1'])->assertRedirect(route('bookings.index'));
        $booking = Booking::query()->firstOrFail();
        $this->assertSame(0, $booking->additional_cost);
        $this->assertSame($package->price, $booking->total_price);
        $this->assertSame(0, $booking->addons()->count());
        $this->assertSame('pending_vendor_approval', $booking->status);
        $this->assertSame(0, $booking->payments()->count());
    }

    public function test_customer_cannot_add_duplicate_or_blocked_dates_to_the_cart(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => User::factory()->vendor()->create()->id]);
        $date = now()->addDays(120)->toDateString();
        $payload = $this->bookingData($package, $date);

        $this->actingAs($user)->post(route('cart.items.store'), $payload)->assertRedirect(route('cart.index'));
        $this->from(route('bookings.create'))
            ->actingAs($user)
            ->post(route('cart.items.store'), $payload)
            ->assertSessionHasErrors('event_date');
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseCount('bookings', 0);

        $blockedDate = DB::table('blocked_dates')->value('date');
        $this->from(route('bookings.create'))
            ->actingAs($user)
            ->post(route('cart.items.store'), $this->bookingData($package, $blockedDate))
            ->assertSessionHasErrors('event_date');

        $reservedDate = now()->addDays(122)->toDateString();
        $this->createBooking($user, $package, $reservedDate);
        $this->from(route('bookings.create'))
            ->actingAs($user)
            ->post(route('cart.items.store'), $this->bookingData($package, $reservedDate))
            ->assertSessionHasErrors('event_date');
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_customer_cannot_add_a_package_that_has_no_vendor(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();

        $this->actingAs($user)
            ->from(route('bookings.create'))
            ->post(route('cart.items.store'), $this->bookingData($package, now()->addDays(120)->toDateString()))
            ->assertSessionHasErrors('package_id');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_customers_cannot_view_or_remove_another_customers_cart_items(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => User::factory()->vendor()->create()->id]);
        $date = now()->addDays(120)->toDateString();

        $this->actingAs($otherUser)
            ->post(route('cart.items.store'), $this->bookingData($package, $date))
            ->assertRedirect(route('cart.index'));
        $cartItem = CartItem::query()->firstOrFail();

        $this->actingAs($owner)
            ->get(route('cart.index'))
            ->assertViewHas('cartItems', fn ($cartItems): bool => $cartItems->isEmpty());
        $this->delete(route('cart.items.destroy', $cartItem))->assertNotFound();
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_vendor_approval_is_required_before_payment_and_payment_start_reserves_the_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $date = now()->addDays(120)->toDateString();
        $booking = $this->createBooking($user, $package, $date, [
            'status' => 'pending_vendor_approval',
            'reserved_date' => null,
            'payment_deadline' => null,
        ]);

        $this->actingAs($user)
            ->post(route('payments.start', $booking))
            ->assertSessionHasErrors('booking');
        $this->assertDatabaseCount('payments', 0);
        $this->assertNull($booking->fresh()->reserved_date);

        $approvedAt = now();
        $booking->update([
            'status' => 'approved',
            'reserved_date' => $date,
            'vendor_approved_at' => $approvedAt,
        ]);
        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSeeText('Disetujui Vendor')
            ->assertSeeText('tanggal ditahan');
        $this->post(route('payments.start', $booking))
            ->assertRedirect(route('payments.show', $booking));

        $booking->refresh();
        $this->assertSame('pending_payment', $booking->status);
        $this->assertSame($date, $booking->reserved_date);
        $this->assertEquals($approvedAt->copy()->addHours(24)->timestamp, $booking->payment_deadline->timestamp);
        $this->assertSame((int) ceil($booking->total_price * 0.3), $booking->payments()->firstOrFail()->amount);
        $availability = $this->getJson(route('availability', ['month' => substr($date, 0, 7)]));
        $availability->assertOk();
        $this->assertContains($date, $availability->json('unavailable_dates'));
    }

    public function test_vendor_approval_that_is_not_paid_within_24_hours_releases_the_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => User::factory()->vendor()->create()->id]);
        $date = now()->addDays(120)->toDateString();
        $booking = $this->createBooking($user, $package, $date, [
            'status' => 'approved',
            'vendor_approved_at' => now()->subHours(25),
        ]);

        $this->assertSame(1, app(ExpirePendingBookings::class)->handle());

        $booking->refresh();
        $this->assertSame('expired', $booking->status);
        $this->assertNull($booking->reserved_date);
        $this->actingAs($user)
            ->post(route('cart.items.store'), $this->bookingData($package, $date))
            ->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('cart_items', 1);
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
