<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Gallery;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Models\Testimonial;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Dekorasi akad intimate', 'category' => 'decoration', 'description' => 'Dekorasi khusus untuk prosesi akad.', 'price' => 6000000],
            ['name' => 'Dekorasi pelaminan premium', 'category' => 'decoration', 'description' => 'Pelaminan dan dekorasi utama dengan bunga pilihan.', 'price' => 12000000],
            ['name' => 'Dekorasi area penerima tamu', 'category' => 'decoration', 'description' => 'Area penyambutan tamu dengan dekorasi senada.', 'price' => 2800000],
            ['name' => 'Backdrop photowall premium', 'category' => 'decoration', 'description' => 'Backdrop tambahan untuk area foto tamu.', 'price' => 3500000],
            ['name' => 'Tambahan catering 50 tamu', 'category' => 'catering', 'description' => 'Tambahan sajian catering untuk 50 tamu.', 'price' => 4500000],
            ['name' => 'Meja dessert 50 porsi', 'category' => 'catering', 'description' => 'Pilihan dessert tambahan untuk 50 tamu.', 'price' => 3200000],
            ['name' => 'Live cooking stall 100 porsi', 'category' => 'catering', 'description' => 'Satu stall live cooking dengan 100 porsi sajian.', 'price' => 5500000],
            ['name' => 'Welcome drink 100 gelas', 'category' => 'catering', 'description' => 'Minuman sambutan untuk 100 tamu pertama.', 'price' => 1800000],
            ['name' => 'Fotografer pernikahan 6 jam', 'category' => 'photography', 'description' => 'Dokumentasi foto acara hingga 6 jam.', 'price' => 5500000],
            ['name' => 'Video highlight cinematic', 'category' => 'photography', 'description' => 'Video highlight sinematik momen acara.', 'price' => 6500000],
            ['name' => 'Fotografer kedua 4 jam', 'category' => 'photography', 'description' => 'Fotografer tambahan untuk menangkap momen dari sudut berbeda.', 'price' => 3500000],
            ['name' => 'Album foto cetak premium', 'category' => 'photography', 'description' => 'Album foto cetak hardcover untuk kenangan keluarga.', 'price' => 2200000],
            ['name' => 'MC profesional', 'category' => 'entertainment', 'description' => 'Pembawa acara untuk resepsi pernikahan.', 'price' => 2500000],
            ['name' => 'Live music akustik', 'category' => 'entertainment', 'description' => 'Penampilan musik akustik selama resepsi.', 'price' => 5000000],
            ['name' => 'Penyanyi solo', 'category' => 'entertainment', 'description' => 'Penampilan penyanyi solo untuk mengiringi resepsi.', 'price' => 3500000],
            ['name' => 'Saxophone set', 'category' => 'entertainment', 'description' => 'Penampilan saxophone untuk suasana resepsi yang hangat.', 'price' => 4000000],
            ['name' => 'Makeup artist pengantin', 'category' => 'makeup', 'description' => 'Rias pengantin untuk satu rangkaian acara.', 'price' => 4500000],
            ['name' => 'Makeup ibu pengantin', 'category' => 'makeup', 'description' => 'Rias untuk satu orang ibu pengantin.', 'price' => 2500000],
            ['name' => 'Busana pengantin tambahan', 'category' => 'makeup', 'description' => 'Satu set busana pengantin tambahan.', 'price' => 5500000],
            ['name' => 'Busana orang tua', 'category' => 'makeup', 'description' => 'Busana untuk sepasang orang tua pengantin.', 'price' => 3500000],
            ['name' => 'Photobooth 3 jam', 'category' => 'other', 'description' => 'Photobooth dengan cetak foto untuk tamu.', 'price' => 2500000],
            ['name' => 'Koordinator acara hari-H', 'category' => 'other', 'description' => 'Koordinator tambahan untuk membantu kelancaran acara.', 'price' => 3500000],
            ['name' => 'LED screen resepsi', 'category' => 'other', 'description' => 'Layar LED untuk menampilkan foto dan video acara.', 'price' => 6000000],
            ['name' => 'Welcome sign dan guest book', 'category' => 'other', 'description' => 'Papan sambutan dan buku ucapan untuk para tamu.', 'price' => 1500000],
        ] as $addon) {
            Addon::updateOrCreate(['name' => $addon['name']], [...$addon, 'is_active' => true]);
        }

        $packages = [
            [
                'slug' => 'sakura-intimate',
                'name' => 'Sakura Intimate',
                'short_description' => 'Perayaan hangat untuk momen yang terasa dekat.',
                'description' => 'Paket pernikahan intim dengan sentuhan dekorasi lembut dan layanan personal.',
                'price' => 27500000,
                'guest_capacity' => 200,
                'cover_image_url' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=80',
                'terms' => 'Harga berlaku untuk satu hari acara. Biaya transportasi di luar area layanan dapat dikenakan terpisah.',
                'is_featured' => true,
                'is_active' => true,
                'features' => ['Dekorasi intimate', 'Catering 200 tamu', 'MC profesional', 'Dokumentasi foto', 'Rias pengantin'],
            ],
            [
                'slug' => 'amara-classic',
                'name' => 'Amara Classic',
                'short_description' => 'Perayaan klasik yang anggun untuk keluarga besar.',
                'description' => 'Paket lengkap untuk acara resepsi dengan pilihan dekorasi elegan dan koordinasi acara.',
                'price' => 48500000,
                'guest_capacity' => 500,
                'cover_image_url' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1200&q=80',
                'terms' => 'Harga berlaku untuk satu hari acara. Biaya transportasi di luar area layanan dapat dikenakan terpisah.',
                'is_featured' => true,
                'is_active' => true,
                'features' => ['Dekorasi klasik', 'Catering 500 tamu', 'MC profesional', 'Foto dan video', 'Rias dan busana pengantin'],
            ],
            [
                'slug' => 'seruni-signature',
                'name' => 'Seruni Signature',
                'short_description' => 'Pengalaman istimewa dengan layanan yang lebih personal.',
                'description' => 'Paket signature dengan dekorasi khusus, dokumentasi lengkap, dan pendamping acara.',
                'price' => 78000000,
                'guest_capacity' => 800,
                'cover_image_url' => 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=1200&q=80',
                'terms' => 'Harga berlaku untuk satu hari acara. Biaya transportasi di luar area layanan dapat dikenakan terpisah.',
                'is_featured' => true,
                'is_active' => true,
                'features' => ['Dekorasi signature', 'Catering 800 tamu', 'MC dan koordinator acara', 'Foto dan video sinematik', 'Rias, busana, dan pergantian busana'],
            ],
        ];

        foreach ($packages as $packageData) {
            $features = $packageData['features'];
            unset($packageData['features']);

            $package = Package::updateOrCreate(['slug' => $packageData['slug']], $packageData);

            foreach ($features as $sortOrder => $name) {
                PackageFeature::updateOrCreate(
                    ['package_id' => $package->id, 'name' => $name],
                    ['sort_order' => $sortOrder + 1],
                );
            }
        }

        $galleryItems = [
            ['slug' => 'dekorasi-garden-01', 'title' => 'Dekorasi Garden Romantis', 'category' => 'decoration', 'image_url' => 'https://images.unsplash.com/photo-1519225421980-715cb0215aed?auto=format&fit=crop&w=1200&q=80', 'description' => 'Dekorasi bernuansa taman dengan bunga putih dan hijau.'],
            ['slug' => 'dekorasi-elegan-01', 'title' => 'Dekorasi Elegan', 'category' => 'decoration', 'image_url' => 'https://images.unsplash.com/photo-1507504031003-b417219a0fde?auto=format&fit=crop&w=1200&q=80', 'description' => 'Palet warna hangat untuk suasana yang intim.'],
            ['slug' => 'venue-outdoor-01', 'title' => 'Venue Outdoor', 'category' => 'venue', 'image_url' => 'https://images.unsplash.com/photo-1510076857177-7470076d4098?auto=format&fit=crop&w=1200&q=80', 'description' => 'Pilihan venue terbuka untuk perayaan sore hari.'],
            ['slug' => 'venue-ballroom-01', 'title' => 'Ballroom Klasik', 'category' => 'venue', 'image_url' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1200&q=80', 'description' => 'Ruang resepsi yang nyaman untuk keluarga dan kerabat.'],
            ['slug' => 'dokumentasi-momen-01', 'title' => 'Momen Penuh Cerita', 'category' => 'documentation', 'image_url' => 'https://images.unsplash.com/photo-1537633552985-df8429e8048b?auto=format&fit=crop&w=1200&q=80', 'description' => 'Dokumentasi candid sepanjang hari istimewa.'],
            ['slug' => 'dokumentasi-akad-01', 'title' => 'Akad yang Khidmat', 'category' => 'documentation', 'image_url' => 'https://images.unsplash.com/photo-1523438885200-e635ba2c371e?auto=format&fit=crop&w=1200&q=80', 'description' => 'Mengabadikan momen akad bersama keluarga.'],
        ];

        foreach ($galleryItems as $sortOrder => $galleryItem) {
            Gallery::updateOrCreate(
                ['slug' => $galleryItem['slug']],
                [...$galleryItem, 'sort_order' => $sortOrder + 1, 'is_published' => true],
            );
        }

        $testimonials = [
            ['slug' => 'alya-dan-raka', 'customer_name' => 'Alya & Raka', 'event_label' => 'Pernikahan • Jakarta', 'quote' => 'Timnya sangat membantu dari persiapan sampai hari acara. Semua terasa rapi dan hangat.', 'rating' => 5],
            ['slug' => 'nisa-dan-dimas', 'customer_name' => 'Nisa & Dimas', 'event_label' => 'Pernikahan • Bandung', 'quote' => 'Dekorasinya cantik, makanan disukai keluarga, dan kami bisa menikmati hari tanpa khawatir.', 'rating' => 5],
            ['slug' => 'putri-dan-arya', 'customer_name' => 'Putri & Arya', 'event_label' => 'Pernikahan • Bogor', 'quote' => 'Komunikasinya jelas dan setiap detail acara terasa diperhatikan dengan baik.', 'rating' => 5],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::updateOrCreate(
                ['slug' => $testimonial['slug']],
                [...$testimonial, 'is_published' => true],
            );
        }

        foreach ([21, 35, 49, 63, 90] as $daysFromToday) {
            $date = Carbon::today()->addDays($daysFromToday);

            DB::table('blocked_dates')->updateOrInsert(
                ['date' => $date->toDateString()],
                [
                    'reason' => 'Tanggal sudah terisi',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }
}
