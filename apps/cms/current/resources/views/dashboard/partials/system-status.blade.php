{{-- SA-03: kratak semafor stanja sistema, samo za SuperAdministratora (ukljucuje se unutar @if($isSuper)). Podaci iz keša od 2 min. Author: Ald1n <https://ald1n.com> --}}
@if(auth()->user()?->hasRole('superadmin'))
@php
    $sysBoard = app(\App\Services\SystemHealthService::class)->statusSummary();
    $sysLabels = ['healthy' => 'Sve radi', 'warning' => 'Upozorenje', 'critical' => 'Kritično'];
    $sysTone = ['healthy' => 'ok', 'warning' => 'warning', 'critical' => 'danger'];
    $sysProblems = array_values(array_filter($sysBoard['items'], static fn (array $item): bool => $item['status'] !== 'healthy'));
@endphp
<section class="a1-card" data-dashboard-system-status="{{ $sysBoard['status'] }}" aria-labelledby="dash-system-title">
    <div class="a1-card__title">
        <h2 class="a1-h2" id="dash-system-title">Stanje sistema</h2>
        <p class="a1-muted">
            <span class="a1-pill a1-pill--{{ $sysTone[$sysBoard['status']] ?? 'warning' }}">{{ $sysLabels[$sysBoard['status']] ?? $sysBoard['status'] }}</span>
            {{ $sysBoard['counts']['healthy'] }} u redu · {{ $sysBoard['counts']['warning'] }} upozorenja · {{ $sysBoard['counts']['critical'] }} kritično
        </p>
    </div>
    @if($sysProblems !== [])
        <ul class="a1-list">
            @foreach($sysProblems as $problem)
                <li class="a1-item a1-item--plain a1-item--static">
                    <div class="a1-item__main"><span class="a1-item__title">{{ $problem['label'] }}: {{ $problem['value'] }}</span><span class="a1-item__sub">{{ $problem['detail'] }}</span></div>
                    <span class="a1-pill a1-pill--{{ $sysTone[$problem['status']] ?? 'warning' }}">{{ $problem['status'] === 'critical' ? 'Kritično' : 'Upozorenje' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
    <div><a class="a1-btn" href="{{ route('admin.settings.system-health.index') }}">Otvori stanje sistema</a></div>
</section>
@endif
