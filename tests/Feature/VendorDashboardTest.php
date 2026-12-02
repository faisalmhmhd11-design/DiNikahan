<?php

namespace Tests\Feature;

use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VendorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_dashboard_is_restricted_and_only_shows_assigned_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $vendor = User::factory()->vendor()->create();
        $otherVendor = User::factory()->vendor()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $otherPackage = Package::query()->where('slug', 'amara-classic')->firstOrFail();
        $package->update(['vendor_id' => $vendor->id]);
        $otherPackage->update(['vendor_id' => $otherVendor->id]);
        $customer = User::factory()->create();
        $ownBooking = $this->createBooking($customer, $package, now()->addDays(120)->toDateString());
        $otherBooking = $this->createBooking($customer, $otherPackage, now()->addDays(121)->toDateString());

        $this->get(route('vendor.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('vendor.dashboard'))->assertForbidden();
        $this->actingAs($vendor)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee(route('vendor.dashboard'), false)
            ->assertDontSee(route('account.edit'), false)
            ->assertDontSee(route('cart.index'), false)
            ->assertSeeText($ownBooking->booking_code)
            ->assertDontSeeText($otherBooking->booking_code);
        $this->post(route('vendor.bookings.approve', $otherBooking))->assertNotFound();

        $this->assertDatabaseHas('bookings', [
            'id' => $otherBooking->id,
            'status' => 'pending_vendor_approval',
            'reserved_date' => null,
        ]);
    }

    public function test_vendor_can_approve_a_pending_booking_and_reserve_its_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $vendor = User::factory()->vendor()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => $vendor->id]);
        $customer = User::factory()->create();
        $date = now()->addDays(120)->toDateString();
        $booking = $this->createBooking($customer, $package, $date);

        $this->actingAs($vendor)
            ->post(route('vendor.bookings.approve', $booking))
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('approved', $booking->status);
        $this->assertSame($date, $booking->reserved_date);
        $this->assertNotNull($booking->vendor_approved_at);
        $this->assertNull($booking->payment_deadline);
        $this->assertDatabaseCount('payments', 0);

        $this->post(route('vendor.bookings.reject', $booking))
            ->assertSessionHasErrors('booking');
        $this->assertSame('approved', $booking->fresh()->status);
    }

    public function test_vendor_can_reject_a_pending_booking_without_reserving_its_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $vendor = User::factory()->vendor()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => $vendor->id]);
        $customer = User::factory()->create();
        $booking = $this->createBooking($customer, $package, now()->addDays(120)->toDateString());

        $this->actingAs($vendor)
            ->post(route('vendor.bookings.reject', $booking))
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'rejected',
            'reserved_date' => null,
            'vendor_approved_at' => null,
        ]);
    }

    public function test_vendor_cannot_approve_a_booking_for_a_blocked_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $vendor = User::factory()->vendor()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => $vendor->id]);
        $date = now()->addDays(120)->toDateString();
        BlockedDate::query()->create(['date' => $date, 'reason' => 'Tidak tersedia']);
        $booking = $this->createBooking(User::factory()->create(), $package, $date);

        $this->actingAs($vendor)
            ->post(route('vendor.bookings.approve', $booking))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending_vendor_approval',
            'reserved_date' => null,
        ]);
    }

    public function test_vendor_can_toggle_availability_of_an_assigned_package(): void
    {
        $this->seed(DatabaseSeeder::class);
        $vendor = User::factory()->vendor()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => $vendor->id]);

        $this->actingAs($vendor)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSeeText($package->name)
            ->assertSeeText('Tersedia');

        $this->patch(route('vendor.packages.availability.update', $package), ['is_active' => '0'])
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHas('success', "Paket {$package->name} sekarang tidak tersedia untuk booking.");

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'is_active' => false,
        ]);
        $this->get(route('packages.index'))
            ->assertViewHas('packages', fn ($packages): bool => ! $packages->contains('id', $package->id));
        $this->get(route('packages.show', $package))->assertNotFound();

        $this->actingAs($vendor)
            ->patch(route('vendor.packages.availability.update', $package), ['is_active' => '1'])
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHas('success', "Paket {$package->name} sekarang tersedia untuk booking.");

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'is_active' => true,
        ]);
        $this->get(route('packages.index'))
            ->assertViewHas('packages', fn ($packages): bool => $packages->contains('id', $package->id));
    }

    public function test_vendor_cannot_change_another_vendors_package_availability(): void
    {
        $this->seed(DatabaseSeeder::class);
        $vendor = User::factory()->vendor()->create();
        $otherVendor = User::factory()->vendor()->create();
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $package->update(['vendor_id' => $otherVendor->id]);

        $this->actingAs($vendor)
            ->patch(route('vendor.packages.availability.update', $package), ['is_active' => '0'])
            ->assertNotFound();

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'vendor_id' => $otherVendor->id,
            'is_active' => true,
        ]);
    }

    public function test_vendor_cannot_access_customer_account_routes(): void
    {
        $vendor = User::factory()->vendor()->create();

        $this->actingAs($vendor)
            ->get(route('cart.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Untuk membuka area customer, silakan masuk dengan akun customer.');

        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Masuk ke akunmu.')
            ->assertSeeText('Untuk membuka area customer, silakan masuk dengan akun customer.');
    }

    public function test_vendor_login_redirects_to_the_vendor_dashboard(): void
    {
        $vendor = User::factory()->vendor()->create();

        $this->post(route('login.store'), [
            'email' => $vendor->email,
            'password' => 'password',
        ])->assertRedirect(route('vendor.dashboard'));
    }

    public function test_public_registration_cannot_create_a_vendor_account(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'phone' => '081234567890',
            'password' => 'CustomerPass123!',
            'password_confirmation' => 'CustomerPass123!',
            'terms' => '1',
            'role' => 'vendor',
        ])->assertRedirect(route('account.edit'));

        $customer = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $this->assertSame('customer', $customer->role);
    }

    public function test_vendor_account_command_creates_a_vendor_and_assigns_packages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $package = Package::query()->where('slug', 'sakura-intimate')->firstOrFail();
        $existingBooking = $this->createBooking(
            User::factory()->create(),
            $package,
            now()->addDays(120)->toDateString(),
        );
        $password = 'SecureVendorPass123!';

        $this->artisan('vendor:create')
            ->expectsQuestion('Nama vendor', 'Vendor Sakura')
            ->expectsQuestion('Email vendor', 'vendor@example.com')
            ->expectsQuestion('Nomor telepon vendor', '081234567890')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', $password)
            ->expectsQuestion('Ulangi kata sandi', $password)
            ->expectsQuestion('Slug paket yang ditugaskan (pisahkan dengan koma)', 'sakura-intimate')
            ->expectsOutputToContain('Akun vendor vendor@example.com berhasil dibuat')
            ->assertExitCode(0);

        $vendor = User::query()->where('email', 'vendor@example.com')->firstOrFail();
        $this->assertSame('vendor', $vendor->role);
        $this->assertTrue(Hash::check($password, $vendor->password));
        $this->assertDatabaseHas('packages', [
            'slug' => 'sakura-intimate',
            'vendor_id' => $vendor->id,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $existingBooking->id,
            'vendor_id' => $vendor->id,
        ]);
    }

    private function createBooking(User $customer, Package $package, string $date): Booking
    {
        return Booking::query()->create([
            'booking_code' => 'DN-'.fake()->unique()->numerify('##########'),
            'user_id' => $customer->id,
            'vendor_id' => $package->vendor_id,
            'package_id' => $package->id,
            'event_date' => $date,
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'customer_email' => $customer->email,
            'customer_address' => 'Jakarta',
            'guest_count' => 100,
            'venue_address' => 'Gedung Serbaguna, Jakarta',
            'additional_cost' => 0,
            'total_price' => $package->price,
            'status' => 'pending_vendor_approval',
            'payment_deadline' => null,
        ]);
    }
}
