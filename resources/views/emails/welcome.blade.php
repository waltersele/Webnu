@extends('emails.subscriptions._layout')

@section('title', __('mail.welcome.title'))

@section('content')
@php
    $name = $recipient->name ?: explode('@', $recipient->email)[0];
    $days = (int) config('plans.trial_days', 30);
    $onboardingUrl = url('/admin/onboarding');
@endphp

<h1>{{ __('mail.welcome.heading', ['name' => $name]) }}</h1>

<p>
    {!! __('mail.welcome.intro', ['days' => $days]) !!}
</p>

<p>
    {!! __('mail.welcome.next_step') !!}
</p>

<p class="actions">
    <a href="{{ $onboardingUrl }}" class="btn">{{ __('mail.welcome.cta') }}</a>
</p>

<p>
    {!! __('mail.welcome.after_trial') !!}
</p>
@endsection
