@extends('emails.subscriptions._layout')

@section('title', __('mail.subscriptions.trial_ending.title'))

@section('content')
@php
    $name = $recipient->name ?: explode('@', $recipient->email)[0];
    $endsAt = $recipient->trial_ends_at;
    $daysLeft = $endsAt ? max(0, (int) now()->diffInDays($endsAt, false)) : null;
@endphp

<h1>{{ __('mail.subscriptions.trial_ending.heading', ['name' => $name]) }}</h1>

<p>
    @if($daysLeft !== null && $daysLeft > 0)
        {!! __('mail.subscriptions.trial_ending.ends_in', ['days' => e(trans_choice('mail.days', $daysLeft))]) !!}
    @elseif($endsAt)
        {!! __('mail.subscriptions.trial_ending.ends_on', ['date' => e($endsAt->format(__('mail.date_format')))]) !!}
    @else
        {!! __('mail.subscriptions.trial_ending.ending') !!}
    @endif
</p>

<p>
    {{ __('mail.subscriptions.trial_ending.features') }}
</p>

<p class="actions">
    <a href="{{ $billingUrl }}" class="btn">{{ __('mail.subscriptions.trial_ending.cta') }}</a>
</p>

<p>
    {!! __('mail.subscriptions.trial_ending.free') !!}
</p>
@endsection
