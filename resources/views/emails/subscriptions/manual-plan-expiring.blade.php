@extends('emails.subscriptions._layout')

@section('title', __('mail.subscriptions.manual_plan_expiring.title'))

@section('content')
@php
    $name = $recipient->name ?: explode('@', $recipient->email)[0];
    $endsAt = $recipient->manual_plan_until;
    $daysLeft = $endsAt ? max(0, (int) now()->diffInDays($endsAt, false)) : null;
@endphp

<h1>{{ __('mail.subscriptions.manual_plan_expiring.heading', ['name' => $name]) }}</h1>

<p>
    @if($daysLeft !== null && $daysLeft > 0)
        {!! __('mail.subscriptions.manual_plan_expiring.ends_in', ['days' => e(trans_choice('mail.days', $daysLeft))]) !!}
    @elseif($endsAt)
        {!! __('mail.subscriptions.manual_plan_expiring.ends_on', ['date' => e($endsAt->format(__('mail.date_format')))]) !!}
    @else
        {{ __('mail.subscriptions.manual_plan_expiring.ending') }}
    @endif
</p>

<p>
    {{ __('mail.subscriptions.manual_plan_expiring.after') }}
</p>

<p class="actions">
    <a href="{{ $billingUrl }}" class="btn">{{ __('mail.subscriptions.manual_plan_expiring.cta') }}</a>
</p>

<p>
    {{ __('mail.subscriptions.manual_plan_expiring.data_kept') }}
</p>
@endsection
