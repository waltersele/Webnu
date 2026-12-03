@extends('emails.subscriptions._layout')

@section('title', __('mail.subscriptions.payment_succeeded.title'))

@section('content')
@php
    $name = $recipient->name ?: explode('@', $recipient->email)[0];
    $invoiceUrl = $context['invoice_url'] ?? null;
    $amount = $context['amount_formatted'] ?? null;
    $periodLabel = $context['period_label'] ?? null;
    $period = $periodLabel ? ' ('.e($periodLabel).')' : '';
@endphp

<h1>{{ __('mail.subscriptions.payment_succeeded.heading', ['name' => $name]) }}</h1>

<p>
    @if($amount)
        {!! __('mail.subscriptions.payment_succeeded.renewed_amount', ['amount' => e($amount), 'period' => $period]) !!}
    @else
        {!! __('mail.subscriptions.payment_succeeded.renewed', ['period' => $period]) !!}
    @endif
</p>

<p>
    {{ __('mail.subscriptions.payment_succeeded.nothing_to_do') }}
</p>

<p class="actions">
    @if($invoiceUrl)
        <a href="{{ $invoiceUrl }}" class="btn">{{ __('mail.subscriptions.payment_succeeded.download_invoice') }}</a>
    @else
        <a href="{{ $billingUrl }}" class="btn">{{ __('mail.subscriptions.payment_succeeded.view_invoices') }}</a>
    @endif
</p>
@endsection
