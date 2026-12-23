{{-- Public status page (/up). No session, no database needed, no details beyond the state. Author: Ald1n <https://ald1n.com> --}}
@php
    $labels = ['ok' => 'Radi', 'warn' => 'Smetnje', 'down' => 'Ne radi', 'unknown' => 'Nema podataka'];
    $dayLabels = ['ok' => 'bez smetnji', 'warn' => 'smetnje', 'down' => 'prekid', 'none' => 'nema podataka'];
    $marks = ['ok' => '✓', 'warn' => '!', 'down' => '✕', 'unknown' => '?', 'recovered' => '!'];
    $headlines = [
        'ok' => 'Svi sistemi rade',
        'warn' => 'Radimo uz smetnje',
        'down' => 'Imamo prekid u radu',
        'recovered' => 'Sistemi rade, danas je bilo smetnji',
    ];
    $asset = static fn (string $path): string => asset($path).'?v='.(int) @filemtime(public_path($path));
@endphp
<!doctype html>
<html lang="sr-Latn" data-theme="system">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="author" content="Ald1n">
    <link rel="author" href="https://ald1n.com">
    <title>Stanje sistema · {{ $brand['name'] }}</title>
    @if($brand['favicon'])
        <link rel="icon" href="{{ $brand['favicon'] }}">
    @endif
    <link rel="stylesheet" href="{{ $asset('assets/css/ald1n-tokens.css') }}">
    <link rel="stylesheet" href="{{ $asset('assets/css/ald1n-admin.css') }}">
    <link rel="stylesheet" href="{{ $asset('assets/css/ald1n-status.css') }}">
    @include('layouts.partials.theme-bootstrap')
</head>
<body class="a1-body st-body" id="a1-top">
<main class="st">
    <header class="st-brand">
        @if($brand['light'] || $brand['dark'])
            <img class="st-logo st-logo--light" src="{{ $brand['light'] ?: $brand['dark'] }}" alt="{{ $brand['alt'] }}">
            <img class="st-logo st-logo--dark" src="{{ $brand['dark'] ?: $brand['light'] }}" alt="{{ $brand['alt'] }}">
        @else
            <span class="st-mark" aria-hidden="true">A</span>
            <strong>{{ $brand['name'] }}</strong>
        @endif
    </header>

    <section class="st-hero st--{{ $overall }}" aria-labelledby="st-title">
        <span class="st-hero__mark" aria-hidden="true">{{ $marks[$overall] }}</span>
        <div>
            <h1 id="st-title">{{ $headlines[$overall] }}</h1>
            <p>Stanje provjeravamo pri svakom otvaranju stranice, a istoriju bilježimo svakih pet minuta.</p>
        </div>
    </section>

    <ul class="st-list">
        @foreach($components as $key => $label)
            <li class="st-card" data-component="{{ $key }}" data-state="{{ $states[$key] }}">
                <div class="st-card__head">
                    <h2>{{ $label }}</h2>
                    <span class="st-badge st--{{ $states[$key] }}"><span aria-hidden="true">{{ $marks[$states[$key]] }}</span> {{ $labels[$states[$key]] }}</span>
                </div>
                <ol class="st-days" aria-label="{{ $label }}: posljednjih 30 dana">
                    @foreach($days[$key] as $date => $state)
                        @php($text = date('d.m.', strtotime($date)).' '.$dayLabels[$state])
                        <li class="st-day st-day--{{ $state }}" title="{{ $text }}"><span class="st-sr">{{ $text }}</span></li>
                    @endforeach
                </ol>
                <div class="st-scale" aria-hidden="true"><span>prije 30 dana</span><span>danas</span></div>
            </li>
        @endforeach
    </ul>

    <ul class="st-legend" aria-label="Legenda">
        <li><i class="st-day st-day--ok" aria-hidden="true"></i> Bez smetnji</li>
        <li><i class="st-day st-day--warn" aria-hidden="true"></i> Smetnje</li>
        <li><i class="st-day st-day--down" aria-hidden="true"></i> Prekid ili dan bez mjerenja</li>
        <li><i class="st-day st-day--none" aria-hidden="true"></i> Nema podataka</li>
    </ul>
</main>
@include('layouts.partials.back-to-top')
</body>
</html>
