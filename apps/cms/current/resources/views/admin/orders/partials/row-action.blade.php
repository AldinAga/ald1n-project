{{-- Jedna akcija reda porudžbine. $kind: confirm | complete. $menu=true je prikazuje kao stavku menija "Još". --}}
@php($btn = ($menu ?? false) ? 'a1-nav-dd__item' : 'a1-btn a1-btn--sm')
@if($kind === 'confirm')
    {{-- Potvrda iz liste: POST sa tokenom svežine (isti token kao na detalju); zastarjeli token vraća na listu uz poruku. --}}
    <form class="a1-ol-inline" method="post" action="{{ route('admin.orders.confirm', $order) }}">
        @csrf
        <input type="hidden" name="order_version_token" value="{{ app(\App\Services\OrderVersionService::class)->token($order) }}">
        <input type="hidden" name="from_list" value="1">
        <button class="{{ $btn }}" type="submit" aria-label="Potvrdi porudžbinu: {{ $order->order_number }}" data-confirm-message="Potvrditi porudžbinu {{ $order->order_number }}?">Potvrdi</button>
    </form>
@else
    <a class="{{ $btn }}" href="{{ route('admin.orders.show', $order) }}#order-workspace-logistics-actions" aria-label="Potvrdi isporuku: {{ $order->order_number }}">Potvrdi isporuku</a>
@endif
