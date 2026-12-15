@extends('layouts.app')
@section('title', 'Povuci nalog — pregled posledica')
@section('content')
@include('admin.partials.g5-styles')
@php
    $graceDays = \App\Services\UserDeletionService::graceDays();
    $anonymizeOn = now()->addDays($graceDays)->format('d.m.Y.');
@endphp
<div class="a1-ops a1-g5 a1-g5-narrow" data-user-retirement-preview>
    <section class="a1-card">
        <h1 class="a1-title">Povuci nalog</h1>
        <p class="a1-text">
            <strong>{{ $target->displayName() }}</strong> · {{ $target->username }}.
            Povlačenje je <strong>odmah na snazi</strong>: nalog se odmah blokira i uklanja iz operativnog spiska korisnika. SuperAdministrator ga može vratiti do anonimizacije.
            Korisnički zapis i poslovna istorija se ne brišu fizički.
        </p>
        <p class="a1-text" data-retirement-anonymization>
            <strong>Anonimizacija nakon {{ $graceDays }} dana</strong> (oko {{ $anonymizeOn }}):
            ime, e-pošta, telefon i adresa se tada anonimizuju.
            Narudžbine, provizije, uplate i evidencija izmena ostaju.
        </p>

        <h2 class="a1-h3">Istorija koja ostaje nepromenjena</h2>
        <dl class="a1-dl">
            <div class="a1-dl__row"><dt>Provizije</dt><dd>{{ $impact['commissions'] }}</dd></div>
            <div class="a1-dl__row"><dt>Garancije</dt><dd>{{ $impact['warranties'] }}</dd></div>
            <div class="a1-dl__row"><dt>Korisnički razgovori</dt><dd>{{ $impact['conversations'] }}</dd></div>
            <div class="a1-dl__row"><dt>Istorijske dodele dobavljača</dt><dd>{{ $impact['assignments'] }}</dd></div>
        </dl>

        <h2 class="a1-h3">Aktivna zaduženja koja se prenose na SuperAdministratora</h2>
        <dl class="a1-dl">
            <div class="a1-dl__row"><dt>Porudžbine — vlasništvo</dt><dd>{{ $impact['orders'] }}</dd></div>
            <div class="a1-dl__row"><dt>Porudžbine — odgovorni dobavljač</dt><dd>{{ $impact['supplier_orders'] }}</dd></div>
            <div class="a1-dl__row"><dt>Reklamacije</dt><dd>{{ $impact['after_sales_cases'] }}</dd></div>
            <div class="a1-dl__row"><dt>Postprodajne radnje</dt><dd>{{ $impact['after_sales_actions'] }}</dd></div>
            <div class="a1-dl__row"><dt>Aktivni razgovori</dt><dd>{{ $impact['portal_assignments'] }}</dd></div>
            <div class="a1-dl__row"><dt>Predmeti potraživanja</dt><dd>{{ $impact['receivable_cases'] }}</dd></div>
        </dl>
        <p class="a1-os-note" role="status">
            Laravel je proverio <strong>{{ $impact['foreign_keys'] }} stranih ključeva</strong>
            i <strong>{{ $impact['unconstrained_history'] }} istorijskih kolona bez FK</strong>.
            Prenosi i audit zapisi izvršavaju se u jednoj transakciji.
            Svaka promena šeme ili konflikt prekida postupak bez delimičnog upisa.
        </p>

        <form class="a1-form" method="post" action="{{ route('admin.users.retirement.store', $target) }}">
            @csrf
            <div class="a1-field">
                <label class="a1-label" for="retirement-reason">Razlog povlačenja (upisuje se u evidenciju izmena)</label>
                <textarea class="a1-input" id="retirement-reason" name="reason" required minlength="5" maxlength="500" rows="3"
                    aria-required="true"
                    @error('reason') aria-invalid="true" aria-describedby="retirement-reason-error" @enderror>{{ old('reason') }}</textarea>
                @error('reason')<p class="a1-error" id="retirement-reason-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="a1-field">
                <label class="a1-label" for="retirement-password">Vaša lozinka (potvrda identiteta)</label>
                <input class="a1-input" id="retirement-password" name="current_password" type="password" required
                    autocomplete="current-password" maxlength="255" aria-required="true"
                    @error('current_password') aria-invalid="true" aria-describedby="retirement-password-error" @enderror>
                @error('current_password')<p class="a1-error" id="retirement-password-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="a1-g5-actions">
                <button class="a1-btn a1-btn--danger a1-g5-wrapbtn" type="submit">Povuci nalog</button>
                <a class="a1-link" href="{{ route('admin.users.index') }}">Nazad na korisnike</a>
            </div>
        </form>
    </section>
</div>
@endsection
