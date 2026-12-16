@extends('layouts.app')
@section('title', 'Integracije')
@section('content')
@php
    $fmt = static fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->timezone(config('app.timezone'))->format('d.m.Y H:i') : null;
    $feedLabels = [
        'settings' => ['ok', 'Postavljen', 'Otisak je sačuvan na ovoj stranici.'],
        'env' => ['warning', 'Postavljen u .env', 'Važi otisak iz .env fajla dok se ovde ne generiše novi token.'],
        'revoked' => ['danger', 'Opozvan', 'Feed odgovara 401 dok se ne generiše novi token.'],
        'none' => ['warning', 'Nije postavljen', 'Feed je isključen (404) dok se ne generiše token.'],
    ];
    [$feedTone, $feedText, $feedHint] = $feedLabels[$feedSource] ?? $feedLabels['none'];
@endphp
<div class="a1-ops a1-set">
@include('admin.settings.partials.context-nav', ['settingsSection' => 'Integracije'])
<header class="a1-pagehead">
    <div class="a1-pagehead__text">
        <span class="a1-eyebrow">Podešavanja bezbednosti</span>
        <h1 class="a1-title">Integracije</h1>
        <p class="a1-lead">Izdavanje i opoziv pristupnih tokena za MCP i za feed partnera trazimnudim. Tokeni se prikazuju samo jednom, u trenutku izdavanja.</p>
    </div>
</header>

<div class="a1-stack">
    <section class="a1-card" aria-labelledby="int-mcp-title">
        <h2 class="a1-h2" id="int-mcp-title">MCP tokeni</h2>
        @unless($mcpEnabled)
        <div class="a1-alert" role="note"><x-icon name="alert" :size="20" :shell="true" /><div class="a1-alert__body"><p>MCP server je trenutno isključen (<code>MCP_ENABLED</code>). Tokeni se mogu izdati, ali ih server ne prihvata dok se ne uključi.</p></div></div>
        @endunless

        @if($mcpTokens->isEmpty())
        <div class="a1-empty"><span class="a1-empty__icon"><x-icon name="lock" :size="28" :shell="true" /></span><p>Nema aktivnih MCP tokena.</p></div>
        @else
        <div class="a1-tablewrap" role="region" aria-label="Aktivni MCP tokeni" tabindex="0">
            <table class="a1-table a1-table--cards">
                <caption class="a1-sr">Aktivni MCP tokeni</caption>
                <thead><tr><th scope="col">Oznaka</th><th scope="col">Vlasnik</th><th scope="col">Sposobnost</th><th scope="col">Kreiran</th><th scope="col">Ističe</th><th scope="col">Zadnje korišćen</th><th scope="col"><span class="a1-sr">Akcije</span></th></tr></thead>
                <tbody>
                @foreach($mcpTokens as $row)
                @php $canWrite = in_array(\App\Mcp\McpTokenService::ABILITY_WRITE, (array) $row->abilities, true); @endphp
                <tr>
                    <td class="a1-table__primary" data-label="Oznaka"><strong>{{ \Illuminate\Support\Str::after($row->name, \App\Mcp\McpTokenService::NAME_PREFIX) }}</strong></td>
                    <td data-label="Vlasnik">{{ $row->tokenable?->username ?? '—' }}</td>
                    <td data-label="Sposobnost"><span class="a1-pill a1-pill--{{ $canWrite ? 'warning' : 'ok' }}">{{ $canWrite ? 'Čitanje i pisanje' : 'Samo čitanje' }}</span></td>
                    <td data-label="Kreiran">{{ $fmt($row->created_at) ?? '—' }}</td>
                    <td data-label="Ističe">{{ $fmt($row->expires_at) ?? 'Bez roka' }}</td>
                    <td data-label="Zadnje korišćen">{{ $fmt($row->last_used_at) ?? 'Još nije korišćen' }}</td>
                    <td class="a1-table__actions">
                        <form method="post" action="{{ route('admin.settings.integrations.mcp.revoke', $row->id) }}">
                            @csrf
                            @method('delete')
                            <button class="a1-btn a1-btn--danger a1-btn--sm" type="submit" data-confirm-message="Opozvati MCP token „{{ \Illuminate\Support\Str::after($row->name, \App\Mcp\McpTokenService::NAME_PREFIX) }}“? Klijent koji ga koristi odmah gubi pristup." data-confirm-tone="danger">Opozovi</button>
                        </form>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <h3 class="a1-h3">Izdaj novi token</h3>
        <form method="post" action="{{ route('admin.settings.integrations.mcp.issue') }}" class="a1-form">
            @csrf
            <label class="a1-field">
                <span class="a1-label">Oznaka</span>
                <input class="a1-input" name="label" maxlength="40" required autocomplete="off" value="{{ old('label', 'claude') }}" pattern="[A-Za-z0-9 ._\-]+">
                <small class="a1-help">Npr. desktop ili telefon. Slova, brojevi, razmak, tačka, donja crta i crtica.</small>
            </label>
            <label class="a1-field">
                <span class="a1-label">Rok važenja</span>
                <select class="a1-select" name="days" required>
                    @foreach([7 => '7 dana', 30 => '30 dana', 90 => '90 dana'] as $days => $text)
                    <option value="{{ $days }}" @selected((int) old('days', 30) === $days)>{{ $text }}</option>
                    @endforeach
                </select>
            </label>
            <label class="a1-check">
                <input class="a1-check__input" type="checkbox" name="write" value="1" @checked(old('write'))>
                <span class="a1-check__box" aria-hidden="true"></span>
                <span>Dozvoli pisanje</span>
            </label>
            <div class="a1-alert" role="note"><x-icon name="alert" :size="20" :shell="true" /><div class="a1-alert__body"><p>Token sa pisanjem može da menja podatke (artikle) uz dvostepenu potvrdu.@unless($mcpWriteEnabled) Pisanje je trenutno isključeno na serveru (<code>MCP_WRITE_ENABLED</code>), pa se sposobnost ne primenjuje dok se ne uključi.@endunless Uključite je samo za klijenta kome verujete.</p></div></div>
            <label class="a1-field">
                <span class="a1-label">Vaša lozinka</span>
                <input class="a1-input" type="password" name="current_password" required maxlength="4096" autocomplete="current-password">
            </label>
            <div><button class="a1-btn a1-btn--primary" type="submit" data-confirm-message="Izdati novi MCP token? Prikazaće se samo jednom.">Izdaj token</button></div>
        </form>
    </section>

    <section class="a1-card" aria-labelledby="int-feed-title">
        <h2 class="a1-h2" id="int-feed-title">Feed trazimnudim</h2>
        <ul class="a1-list">
            <li class="a1-item a1-item--plain a1-item--static">
                <div class="a1-item__main"><span class="a1-item__title">Token feeda</span><span class="a1-item__sub">{{ $feedHint }}</span></div>
                <span class="a1-pill a1-pill--{{ $feedTone }}">{{ $feedText }}</span>
            </li>
            <li class="a1-item a1-item--plain a1-item--static">
                <div class="a1-item__main"><span class="a1-item__title">Postavljen od</span><span class="a1-item__sub">Poslednja generacija ili opoziv sa ove stranice.</span></div>
                <span>{{ $fmt($feedChangedAt) ?? '—' }}</span>
            </li>
            <li class="a1-item a1-item--plain a1-item--static">
                <div class="a1-item__main"><span class="a1-item__title">Poslednji uspešan poziv</span><span class="a1-item__sub">Beleži se od izdavanja ove funkcije; podatak može nestati posle čišćenja keša.</span></div>
                <span>{{ $fmt($feedLastCallAt) ?? 'Nema podataka' }}</span>
            </li>
        </ul>
        <div class="a1-alert" role="note"><x-icon name="alert" :size="20" :shell="true" /><div class="a1-alert__body"><p>Generisanjem novog tokena stari token (uključujući onaj iz <code>.env</code>) odmah prestaje da važi. Partner mora dobiti novi.</p></div></div>
        <form method="post" action="{{ route('admin.settings.integrations.feed.generate') }}" class="a1-form">
            @csrf
            <label class="a1-field">
                <span class="a1-label">Vaša lozinka</span>
                <input class="a1-input" type="password" name="current_password" required maxlength="4096" autocomplete="current-password">
            </label>
            <div><button class="a1-btn a1-btn--primary" type="submit" data-confirm-message="Generisati novi token feeda? Stari token odmah prestaje da važi.">Generiši novi token</button></div>
        </form>
        @if(in_array($feedSource, ['settings', 'env'], true))
        <form method="post" action="{{ route('admin.settings.integrations.feed.revoke') }}" class="a1-form">
            @csrf
            @method('delete')
            <div><button class="a1-btn a1-btn--danger" type="submit" data-confirm-message="Opozvati token feeda? Feed odmah odgovara 401 svima dok se ne generiše novi token." data-confirm-tone="danger">Opozovi</button></div>
        </form>
        @endif
    </section>
</div>

@if($reveal)
<dialog class="a1-dialog" id="token-reveal" open aria-labelledby="token-reveal-title" data-token-reveal>
    <div class="a1-dialog__head"><h2 class="a1-h2" id="token-reveal-title">{{ $reveal['title'] }}</h2></div>
    <div class="a1-dialog__body">
        <div class="a1-alert" role="note"><x-icon name="alert" :size="20" :shell="true" /><div class="a1-alert__body"><p>{{ $reveal['warning'] }}</p></div></div>
        <label class="a1-field">
            <span class="a1-label">Token</span>
            <input class="a1-input" id="token-reveal-value" readonly value="{{ $reveal['token'] }}" autocomplete="off" spellcheck="false" data-token-value>
            <small class="a1-help">{{ $reveal['meta'] }}</small>
        </label>
        <p class="a1-sr" role="status" aria-live="polite" data-token-copy-status></p>
    </div>
    <div class="a1-dialog__foot">
        <button class="a1-btn" type="button" data-token-copy>Kopiraj</button>
        <button class="a1-btn a1-btn--primary" type="button" data-token-done>Sačuvao sam token</button>
    </div>
</dialog>
@push('scripts')
<script>
(() => {
    const dialog = document.querySelector('[data-token-reveal]');
    if (!dialog) return;
    const field = dialog.querySelector('[data-token-value]');
    const status = dialog.querySelector('[data-token-copy-status]');
    const copyButton = dialog.querySelector('[data-token-copy]');
    if (typeof dialog.showModal === 'function') { dialog.removeAttribute('open'); dialog.showModal(); }
    field.focus(); field.select();
    // Escape must not throw the token away by accident; only the explicit button closes the dialog.
    dialog.addEventListener('cancel', (event) => event.preventDefault());
    copyButton.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(field.value); status.textContent = 'Token je kopiran.'; copyButton.textContent = 'Kopirano'; }
        catch (e) { field.focus(); field.select(); status.textContent = 'Kopiranje nije uspelo. Token je označen, pritisnite Ctrl+C.'; }
    });
    dialog.querySelector('[data-token-done]').addEventListener('click', () => {
        field.value = '';
        if (typeof dialog.close === 'function') dialog.close();
        dialog.remove();
    });
})();
</script>
@endpush
@endif
</div>
@endsection
