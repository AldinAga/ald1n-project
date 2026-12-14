@extends('layouts.app')
@section('title', 'Uplate na čekanju')
@section('content')
@php
    $money = static fn ($v): string => number_format((float) $v, 2, ',', '.');
@endphp
{{-- Author: Ald1n <https://ald1n.com> --}}
<div class="a1-ops">
    <header class="a1-pagehead">
        <div class="a1-pagehead__text">
            <span class="a1-eyebrow">Finansije</span>
            <h1 class="a1-title">Uplate na čekanju</h1>
            <p class="a1-lead">Uplate koje su kupci prijavili i koje čekaju provjeru. Potvrdom se uplata knjiži na narudžbu, odbijanje traži razlog.</p>
        </div>
    </header>

    <section class="a1-card" aria-labelledby="pp-title">
        <div class="a1-card__head">
            <h2 class="a1-h2" id="pp-title">Red za provjeru</h2>
            <span class="a1-pill a1-pill--warning">{{ $payments->total() }}</span>
        </div>

        @if($payments->isEmpty())
            <div class="a1-empty"><p>Nema uplata koje čekaju provjeru.</p></div>
        @else
            <div class="a1-tablewrap" role="region" aria-label="Uplate na čekanju" tabindex="0">
                <table class="a1-table a1-table--cards">
                    <caption class="a1-sr">Uplate na čekanju: uplata, narudžba, kupac, iznos, dokaz i radnje</caption>
                    <thead><tr><th scope="col">Uplata</th><th scope="col">Narudžba</th><th scope="col">Kupac</th><th scope="col" class="a1-table__num">Iznos</th><th scope="col">Dokaz</th><th scope="col"><span class="a1-sr">Radnje</span></th></tr></thead>
                    <tbody>
                    @foreach($payments as $payment)
                        @php
                            $order = $payment->order;
                            $ref = $payment->payment_number ?: 'Uplata';
                        @endphp
                        <tr>
                            <td class="a1-table__primary" data-label="Uplata"><strong>{{ $ref }}</strong><span class="a1-ol-sub">{{ $payment->paid_at?->format('d.m.Y') ?? '—' }} · {{ $payment->payment_method ?: '—' }}</span></td>
                            <td data-label="Narudžba"><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                            <td data-label="Kupac">{{ $order->shipping_full_name ?: $order->user?->displayName() ?: 'Kupac' }}</td>
                            <td class="a1-table__num" data-label="Iznos"><strong>{{ $money($payment->amount_rsd) }} RSD</strong></td>
                            <td data-label="Dokaz">
                                @if($payment->proof_path)
                                    <a class="a1-btn a1-btn--sm" target="_blank" rel="noopener" href="{{ route('orders.payments.proof', ['order' => $order->id, 'payment' => $payment->id]) }}" aria-label="Otvori dokaz uplate {{ $ref }}">Otvori</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="a1-table__actions">
                                <div class="a1-rowact">
                                    <form method="post" action="{{ route('admin.orders.payments.verify', ['order' => $order->id, 'payment' => $payment->id]) }}" class="a1-rowact__form">
                                        @csrf
                                        <x-icon-action-pill tone="ok" :label="'Potvrdi uplatu '.$ref" />
                                    </form>
                                    <form method="post" action="{{ route('admin.orders.payments.reject', ['order' => $order->id, 'payment' => $payment->id]) }}" class="a1-rowact__form">
                                        @csrf
                                        <label class="a1-sr" for="pp-reject-{{ $payment->id }}">Razlog odbijanja uplate {{ $ref }}</label>
                                        <input class="a1-input a1-rowact__reason" id="pp-reject-{{ $payment->id }}" name="reason" required maxlength="1000" placeholder="Razlog" title="Razlog odbijanja (obavezan)">
                                        <x-icon-action-pill tone="danger" :label="'Odbij uplatu '.$ref" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $payments->links('partials.ol-pager') }}
        @endif
    </section>
</div>
@endsection
