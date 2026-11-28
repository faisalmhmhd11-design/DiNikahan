<article class="package-card">
    <a class="package-image" href="{{ route('packages.show', $package) }}">
        <img src="{{ $package->cover_image_url }}" alt="{{ $package->name }}" loading="lazy" decoding="async">
        @if ($package->is_featured)
            <span class="package-badge">Pilihan favorit</span>
        @endif
    </a>
    <div class="package-body">
        <h3><a href="{{ route('packages.show', $package) }}">{{ $package->name }}</a></h3>
        <p>{{ $package->short_description }}</p>
        <div class="price">Rp {{ number_format($package->price, 0, ',', '.') }} <small>/ acara</small></div>
        <ul class="feature-list">
            <li>{{ number_format($package->guest_capacity) }} tamu</li>
            @foreach ($package->features->take(3) as $feature)
                <li>{{ $feature->name }}</li>
            @endforeach
        </ul>
        <div class="package-actions">
            <a class="button button-outline button-small" href="{{ route('packages.show', $package) }}">Detail</a>
            @if ($package->vendor?->isVendor())
                <a class="button button-small" href="{{ route('bookings.create', ['package' => $package->slug]) }}">Pilih paket</a>
            @else
                <span class="button button-quiet button-small" aria-disabled="true">Belum tersedia</span>
            @endif
        </div>
    </div>
</article>
