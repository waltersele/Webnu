@extends('emails.subscriptions._layout')

@section('title', __('mail.subscriptions.canceled.title'))

@section('content')
@php
    $name = $recipient->name ?: explode('@', $recipient->email)[0];
    $endsAt = $context['ends_at'] ?? null;
@endphp

<h1>{{ __('mail.subscriptions.canceled.heading', ['name' => $name]) }}</h1>

<p>
    {{ __('mail.subscriptions.canceled.registered') }}
    @if($endsAt)
        {!! __('mail.subscriptions.canceled.access_until', ['date' => e(\Illuminate\Support\Carbon::parse($endsAt)->format(__('mail.date_format')))]) !!}
    @else
        {{ __('mail.subscriptions.canceled.already_free') }}
    @endif
</p>

<p>
    {{ __('mail.subscriptions.canceled.data_kept') }}
</p>

<p class="actions">
    <a href="{{ $billingUrl }}" class="btn">{{ __('mail.subscriptions.canceled.cta') }}</a>
</p>

<p>
    {{ __('mail.subscriptions.canceled.feedback') }}
</p>
@endsection
