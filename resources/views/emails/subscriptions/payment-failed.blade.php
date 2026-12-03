@extends('emails.subscriptions._layout')

@section('title', __('mail.subscriptions.payment_failed.title'))

@section('content')
@php
    $name = $recipient->name ?: explode('@', $recipient->email)[0];
    $invoiceUrl = $context['invoice_url'] ?? null;
    $amount = $context['amount_formatted'] ?? null;
@endphp

<h1>{{ __('mail.subscriptions.payment_failed.heading', ['name' => $name]) }}</h1>

<p>
    @if($amount)
        {!! __('mail.subscriptions.payment_failed.declined_amount', ['amount' => e($amount)]) !!}
    @else
        {{ __('mail.subscriptions.payment_failed.declined') }}
    @endif
</p>

<p>
    {{ __('mail.subscriptions.payment_failed.update_card') }}
</p>

<p class="actions">
    <a href="{{ $billingUrl }}" class="btn">{{ __('mail.subscriptions.payment_failed.cta') }}</a>
    @if($invoiceUrl)
        <a href="{{ $invoiceUrl }}" class="btn btn--secondary" style="margin-left:8px;">{{ __('mail.subscriptions.payment_failed.view_invoice') }}</a>
    @endif
</p>

<p>
    {{ __('mail.subscriptions.payment_failed.pause') }}
</p>
@endsection
