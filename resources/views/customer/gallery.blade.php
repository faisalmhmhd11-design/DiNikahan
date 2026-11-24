@extends('layouts.customer')

@section('title', 'Galeri')
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Inspirasi untuk hari kalian</span><h1>Galeri cerita</h1><p>Intip berbagai momen, dekorasi, dan venue yang pernah kami siapkan.</p></div></section>
    <section class="section"><div class="container">
        <div class="filter-row" style="margin-bottom: 23px">
            <a class="filter-chip {{ !request('category') ? 'active' : '' }}" href="{{ route('gallery') }}">Semua</a>
            <a class="filter-chip {{ request('category') === 'decoration' ? 'active' : '' }}" href="{{ route('gallery', ['category' => 'decoration']) }}">Dekorasi</a>
            <a class="filter-chip {{ request('category') === 'venue' ? 'active' : '' }}" href="{{ route('gallery', ['category' => 'venue']) }}">Venue</a>
            <a class="filter-chip {{ request('category') === 'documentation' ? 'active' : '' }}" href="{{ route('gallery', ['category' => 'documentation']) }}">Dokumentasi</a>
        </div>
        @if ($gallery->count())
            <div class="gallery-grid">
                @foreach ($gallery as $item)
                    <figure class="gallery-item" style="margin: 0"><img src="{{ $item->image_url }}" alt="{{ $item->title }}" loading="lazy" decoding="async"><figcaption class="gallery-caption">{{ $item->title }}</figcaption></figure>
                @endforeach
            </div>
            <div class="pagination">{{ $gallery->links() }}</div>
        @else
            <div class="empty-state">Belum ada foto pada kategori ini.</div>
        @endif
    </div></section>
@endsection
