@extends('layouts.app')

@section('title', 'Povučeni nalozi')

@section('content')
@include('admin.partials.g5-styles')
@include('admin.settings.partials.context-nav', ['settingsSection' => 'Pristup i ovlašćenja'])

@php
    $stateLabels = [
        'pending' => 'Čeka anonimizaciju',
        'waiting_obligations' => 'Čeka zatvaranje obaveza',
        'completed' => 'Anonimizovan',
    ];
    $stateTone = [
        'pending' => ' a1-pill--warning',
        'waiting_obligations' => ' a1-pill--danger',
        'completed' => ' a1-pill--ok',
    ];
    $fmt = static fn ($value): string => \Illuminate\Support\Carbon::parse($value)->format('d.m.Y.');
@endphp

<div class="a1-ops a1-g5" data-access-control-workspace="retired-users">
    <header class="a1-pagehead">
        <div class="a1-pagehead__text">
            <span class="a1-eyebrow">Pristup i ovlašćenja</span>
            <h1 class="a1-title">Povučeni nalozi</h1>
            <p class="a1-lead">Nalozi koji su povučeni i čekaju anonimizaciju ili su već anonimizovani. Ime i e-pošta se ne prikazuju jer se brišu po isteku roka. Povlačenje se može poništiti dok anonimizacija nije izvršena.</p>
        </div>
    </header>

    <nav aria-label="Pristup i ovlašćenja">
        <ul class="a1-tabs">
            <li><a class="a1-tabs__link" href="{{ route('admin.users.index') }}">Korisnici</a></li>
            <li><a class="a1-tabs__link" href="{{ route('admin.user-groups.index') }}">Grupe pristupa</a></li>
            <li><a class="a1-tabs__link" href="{{ route('admin.users.retired') }}" aria-current="page">Povučeni nalozi</a></li>
        </ul>
    </nav>

    <section class="a1-stack" aria-label="Lista povučenih naloga">
        @forelse($users as $user)
            @php
                $request = $requests[(int) $user->id] ?? null;
                $state = $request !== null && isset($stateLabels[(string) $request->status]) ? (string) $request->status : null;
                $due = $request?->grace_until;
                $reason = (string) ($reasons[(int) $user->id] ?? '');
            @endphp
            <article class="a1-card a1-g5-user" data-retired-user="{{ $user->id }}">
                <h2 class="a1-os-heading">Nalog #{{ $user->id }}</h2>
                <p class="a1-muted">Uloga: {{ $user->role?->name ?? 'Bez uloge' }}</p>
                <p>
                    @if($state !== null)
                        <span class="a1-pill{{ $stateTone[$state] }}">{{ $stateLabels[$state] }}</span>
                    @else
                        <span class="a1-pill a1-pill--danger">Anonimizacija nije zakazana</span>
                    @endif
                </p>
                <dl class="a1-dl">
                    <dt>Povučen</dt>
                    <dd>{{ $fmt($user->retired_at) }}</dd>
                    @if($state === 'completed')
                        <dt>Anonimizovan</dt>
                        <dd>{{ $request->completed_at ? $fmt($request->completed_at) : 'Datum nije evidentiran' }}</dd>
                        <dt>Razlog</dt>
                        <dd>Uklonjen pri anonimizaciji (vidi audit log).</dd>
                    @else
                        <dt>Anonimizacija</dt>
                        <dd>{{ $due ? 'nakon '.$fmt($due) : 'Nije zakazana' }}</dd>
                        <dt>Razlog</dt>
                        <dd>{{ $reason !== '' ? $reason : 'Nije evidentiran' }}</dd>
                    @endif
                </dl>
                @if($state !== 'completed')
                    @php $mine = (int) old('restore_user') === (int) $user->id; @endphp
                    <details class="a1-g5-actions" @if($mine) open @endif>
                        <summary class="a1-link">Vrati nalog</summary>
                        <form class="a1-form" method="post" action="{{ route('admin.users.restore', $user) }}">
                            @csrf
                            <input type="hidden" name="restore_user" value="{{ $user->id }}">
                            <p class="a1-muted">Poništava povlačenje i otkazuje anonimizaciju. Prenete porudžbine ostaju kod SuperAdministratora koji je nalog povukao, a pristupi i uređaji se ne vraćaju.</p>
                            <div class="a1-field">
                                <label class="a1-label" for="restore-reason-{{ $user->id }}">Razlog vraćanja (upisuje se u evidenciju izmena)</label>
                                <textarea class="a1-input" id="restore-reason-{{ $user->id }}" name="reason" required minlength="5" maxlength="500" rows="2" aria-required="true">{{ $mine ? old('reason') : '' }}</textarea>
                                @if($mine) @error('reason')<p class="a1-error" role="alert">{{ $message }}</p>@enderror @endif
                            </div>
                            <div class="a1-field">
                                <label class="a1-label" for="restore-password-{{ $user->id }}">Vaša lozinka (potvrda identiteta)</label>
                                <input class="a1-input" id="restore-password-{{ $user->id }}" name="current_password" type="password" required autocomplete="current-password" maxlength="255" aria-required="true">
                                @if($mine) @error('current_password')<p class="a1-error" role="alert">{{ $message }}</p>@enderror @endif
                            </div>
                            <button class="a1-btn a1-g5-wrapbtn" type="submit">Vrati nalog</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <div class="a1-card"><p class="a1-muted">Nema povučenih naloga.</p></div>
        @endforelse
    </section>

    {{ $users->links('partials.ol-pager') }}
</div>
@endsection
