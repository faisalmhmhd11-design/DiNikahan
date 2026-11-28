<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Gallery;
use App\Models\Package;
use App\Models\Testimonial;
use App\Services\ExpirePendingBookings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('customer.home', [
            'packages' => Package::query()->where('is_active', true)->where('is_featured', true)->with(['features', 'vendor'])->take(3)->get(),
            'gallery' => Gallery::query()->where('is_published', true)->orderBy('sort_order')->take(4)->get(),
            'testimonials' => Testimonial::query()->where('is_published', true)->latest()->take(3)->get(),
        ]);
    }

    public function packages(Request $request): View
    {
        $filters = $request->validate([
            'sort' => ['nullable', 'in:price_asc,price_desc'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
        ]);

        $packages = Package::query()
            ->where('is_active', true)
            ->with(['features', 'vendor'])
            ->when(isset($filters['min_price']), fn ($query) => $query->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($query) => $query->where('price', '<=', $filters['max_price']))
            ->when(
                ($filters['sort'] ?? null) === 'price_desc',
                fn ($query) => $query->orderByDesc('price'),
                fn ($query) => $query->orderBy('price'),
            )
            ->paginate(9)
            ->withQueryString();

        return view('customer.packages.index', compact('packages'));
    }

    public function package(Package $package): View
    {
        abort_unless($package->is_active, 404);
        $package->load(['features', 'vendor']);

        return view('customer.packages.show', compact('package'));
    }

    public function gallery(Request $request): View
    {
        $filters = $request->validate([
            'category' => ['nullable', 'in:decoration,venue,documentation'],
        ]);

        $gallery = Gallery::query()
            ->where('is_published', true)
            ->when(isset($filters['category']), fn ($query) => $query->where('category', $filters['category']))
            ->orderBy('sort_order')
            ->paginate(12)
            ->withQueryString();

        return view('customer.gallery', compact('gallery'));
    }

    public function availability(Request $request, ExpirePendingBookings $expiry): JsonResponse
    {
        $expiry->handle();

        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);
        $month = Carbon::createFromFormat('!Y-m', $validated['month']);
        abort_unless($month->format('Y-m') === $validated['month'], 422, 'Format bulan tidak valid.');
        abort_if($month->lt(now()->startOfMonth()), 422, 'Bulan yang diminta sudah lewat.');
        abort_if($month->gt(now()->addMonths(12)->startOfMonth()), 422, 'Tanggal tersedia hingga 12 bulan ke depan.');

        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();
        $blockedDates = BlockedDate::query()->whereBetween('date', [$start, $end])->pluck('date');
        $reservedDates = Booking::query()
            ->whereNotNull('reserved_date')
            ->whereDate('reserved_date', '>=', $start)
            ->whereDate('reserved_date', '<=', $end)
            ->pluck('reserved_date');

        return response()->json([
            'month' => $month->format('Y-m'),
            'unavailable_dates' => $blockedDates->merge($reservedDates)
                ->map(fn ($date) => Carbon::parse($date)->toDateString())
                ->unique()
                ->values(),
        ]);
    }

    public function staticPage(string $page): View
    {
        $pages = [
            'about' => [
                'title' => 'Tentang DiNikahan',
                'intro' => 'Kami percaya setiap perayaan punya cerita yang layak dikenang.',
                'paragraphs' => [
                    'DiNikahan membantu pasangan merencanakan hari istimewa dengan proses yang jelas, layanan yang hangat, dan pilihan paket yang transparan.',
                    'Tim kami mendampingi persiapan dari konsultasi paket hingga koordinasi pada hari acara. Detail layanan dan kebutuhan khusus dibicarakan bersama sebelum booking dikonfirmasi.',
                ],
            ],
            'faq' => [
                'title' => 'Pertanyaan yang sering diajukan',
                'intro' => 'Informasi singkat untuk membantu Anda merencanakan acara.',
                'faqs' => [
                    ['question' => 'Bagaimana cara mengunci tanggal acara?', 'answer' => 'Masukkan detail acara ke keranjang dan kirim permintaan. Vendor akan meninjau terlebih dahulu. Setelah disetujui, mulai pembayaran DP dalam 24 jam untuk menahan tanggal.'],
                    ['question' => 'Apakah harga paket bisa disesuaikan?', 'answer' => 'Harga dasar paket tercantum di halaman paket. Kebutuhan tambahan dapat dikonsultasikan terlebih dahulu sebelum total akhir disepakati.'],
                    ['question' => 'Bagaimana cara mengubah detail booking?', 'answer' => 'Hubungi tim konsultasi melalui WhatsApp dengan menyertakan kode booking. Perubahan tanggal bergantung pada ketersediaan.'],
                    ['question' => 'Apakah pembayaran dilakukan secara online?', 'answer' => 'Untuk simulasi ini pembayaran dilakukan melalui transfer bank dan bukti transfer diunggah dari detail booking.'],
                ],
            ],
            'contact' => [
                'title' => 'Hubungi kami',
                'intro' => 'Kami siap membantu menjawab pertanyaan dan mendiskusikan hari istimewa Anda.',
                'paragraphs' => [
                    'Konsultasi WhatsApp: Senin–Sabtu, pukul 09.00–17.00 WIB.',
                    'Email: halo@dinikahan.example',
                    'Alamat: Jakarta, Indonesia. Pertemuan dapat dijadwalkan terlebih dahulu.',
                ],
            ],
            'cancellation' => [
                'title' => 'Kebijakan pembatalan',
                'intro' => 'Mohon baca ketentuan berikut sebelum mengirimkan booking.',
                'paragraphs' => [
                    'Pembatalan harus diajukan melalui halaman detail booking. Booking yang dibatalkan akan melepaskan tanggal acara dari kalender.',
                    'Jika pembatalan dilakukan kurang dari 30 hari sebelum tanggal acara, DP yang telah dibayarkan hangus dan tidak dapat dikembalikan.',
                    'Untuk pembatalan 30 hari atau lebih sebelum acara, silakan hubungi tim konsultasi untuk membicarakan tindak lanjut pembayaran. Perubahan tanggal mengikuti ketersediaan.',
                    'Booking yang belum mengirimkan bukti DP dalam 24 jam akan kedaluwarsa otomatis dan tanggalnya kembali tersedia.',
                ],
            ],
        ];

        abort_unless(isset($pages[$page]), 404);

        return view('customer.static', ['page' => $pages[$page]]);
    }
}
