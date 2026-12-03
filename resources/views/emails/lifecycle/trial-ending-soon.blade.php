@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.trial_ending_soon.title'))

@section('content')
@php
    $daysLeft = (int) ($context['days_left'] ?? 7);
@endphp
    <h1>{{ $daysLeft <= 1 ? __('mail.lifecycle.trial_ending_soon.heading_tomorrow') : __('mail.lifecycle.trial_ending_soon.heading_days', ['days' => $daysLeft]) }}</h1>
    <p>{{ __('mail.lifecycle.trial_ending_soon.body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
