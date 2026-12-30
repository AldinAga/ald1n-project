{{-- Main photo check. A thumbnail posts to the same action as the star in the product gallery. Author: Ald1n <https://ald1n.com> --}}
@extends('layouts.app')
@section('title', 'Glavne fotografije')
@section('content')
@include('admin.products.partials.styles')
<div class="a1-ops">
    <header class="a1-pagehead">
        <div class="a1-pagehead__text">
            <span class="a1-eyebrow">Administracija kataloga</span>
            <h1 class="a1-title">Glavne fotografije</h1>
            <p class="a1-lead">Aktivni artikli na lageru. Dodirni malu fotografiju da postane glavna. Upozorenja ne otkrivaju odsečen uređaj ni zatvoren poklopac, zato pregledaj i ostale.</p>
        </div>
        <div class="a1-pagehead__actions">
            <span class="a1-pill">{{ $products->total() }} artikala</span>
            @if($onlyWarnings)
                <a class="a1-btn" href="{{ route('admin.products.photo-check') }}">Prikaži sve</a>
            @else
                <a class="a1-btn" href="{{ route('admin.products.photo-check', ['warnings' => 1]) }}">Samo sa upozorenjima</a>
            @endif
        </div>
    </header>

    <span class="image-sort-status" data-image-sort-status role="status"></span>

    <div class="a1-pc-check">
        @forelse($products as $product)
            @php $primary = $product->images->first(); @endphp
            <article class="a1-card a1-pc-check__item">
                <a class="a1-pc-check__main" href="{{ route('admin.products.images.index', $product) }}">
                    <img src="{{ $primary->display_url }}" alt="Glavna fotografija: {{ $product->name }}" loading="lazy">
                </a>
                <h2 class="a1-h3">{{ $product->name }}</h2>
                <p class="a1-muted">SKU {{ $product->sku }}</p>
                @foreach($warnings[$product->id] ?? [] as $warning)
                    <span class="a1-pill a1-pill--warning a1-pill--wrap">{{ $warning }}</span>
                @endforeach
                <div class="a1-pc-check__thumbs">
                    @foreach($product->images->slice(1) as $image)
                        <form id="primary-{{ $image->id }}" method="post" action="{{ route('admin.products.images.primary', [$product, $image]) }}" data-image-ajax-form data-image-action="primary">
                            @csrf
                            @method('PATCH')
                            <button class="a1-pc-check__thumb" type="submit" form="primary-{{ $image->id }}" aria-label="Postavi fotografiju {{ $loop->iteration + 1 }} kao glavnu za {{ $product->sku }}">
                                <img src="{{ $image->thumbnail_url }}" alt="" loading="lazy">
                            </button>
                        </form>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="a1-empty"><span class="a1-empty__icon"><x-icon name="image" size="28" /></span><p>Nema artikala za proveru.</p></div>
        @endforelse
    </div>

    {{ $products->links('partials.ol-pager') }}
</div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('_csp_nonce') }}" src="{{ asset('assets/js/product-media-manager.js') }}?v={{ config('app.version') }}" defer></script>
@endpush
