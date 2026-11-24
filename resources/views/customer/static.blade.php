@extends('layouts.customer')

@section('title', $page['title'])
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">DiNikahan</span><h1>{{ $page['title'] }}</h1><p>{{ $page['intro'] }}</p></div></section>
    <section class="section"><div class="container prose">
        @foreach ($page['paragraphs'] ?? [] as $paragraph)
            <p>{{ $paragraph }}</p>
        @endforeach
        @foreach ($page['faqs'] ?? [] as $faq)
            <article class="faq-item"><h3>{{ $faq['question'] }}</h3><p>{{ $faq['answer'] }}</p></article>
        @endforeach
        @if (request()->routeIs('contact'))
            <a class="button" href="https://wa.me/{{ config('services.whatsapp.number', '6281234567890') }}?text={{ rawurlencode('Halo DiNikahan, saya ingin konsultasi wedding.') }}" target="_blank" rel="noopener noreferrer">Chat melalui WhatsApp</a>
        @endif
        @if (request()->routeIs('cancellation-policy'))
            <a class="button button-outline" href="{{ route('bookings.index') }}">Lihat booking saya</a>
        @endif
    </div></section>
@endsection
