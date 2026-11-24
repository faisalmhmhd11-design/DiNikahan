@extends('layouts.customer')

@section('title', 'Paket wedding')
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Pilih cerita kalian</span><h1>Paket wedding</h1><p>Pilihan paket dengan harga, kapasitas, dan fasilitas yang jelas untuk membantu kamu menentukan langkah berikutnya.</p></div></section>
    <section class="section"><div class="container">
        <form class="toolbar" method="GET" action="{{ route('packages.index') }}">
            <span class="text-muted small">{{ $packages->total() }} paket tersedia</span>
            <div class="filter-row">
                <label class="small" for="sort">Urutkan harga</label>
                <select class="filter-chip" name="sort" id="sort" onchange="this.form.submit()">
                    <option value="price_asc" @selected(request('sort', 'price_asc') === 'price_asc')>Terendah ke tertinggi</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Tertinggi ke terendah</option>
                </select>
                <input class="filter-chip" style="width: 130px" type="number" name="min_price" min="0" placeholder="Harga min." value="{{ request('min_price') }}" aria-label="Harga minimum">
                <input class="filter-chip" style="width: 130px" type="number" name="max_price" min="0" placeholder="Harga maks." value="{{ request('max_price') }}" aria-label="Harga maksimum">
                <button class="button button-small" type="submit">Terapkan</button>
            </div>
        </form>
        @if ($packages->count())
            <div class="grid grid-3">
                @foreach ($packages as $package)
                    @include('customer.partials.package-card', ['package' => $package])
                @endforeach
            </div>
            <div class="pagination">{{ $packages->links() }}</div>
        @else
            <div class="empty-state">Belum ada paket sesuai filter ini. Coba rentang harga yang berbeda.</div>
        @endif
    </div></section>
@endsection
