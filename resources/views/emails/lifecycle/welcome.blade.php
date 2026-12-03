@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.welcome.title'))

@section('content')
    <h1>{{ $recipient->name ? __('mail.lifecycle.welcome.heading_named', ['name' => $recipient->name]) : __('mail.lifecycle.welcome.heading') }}</h1>
    <p>{{ __('mail.lifecycle.welcome.intro') }}</p>
    <p>{{ __('mail.lifecycle.welcome.steps') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
    <p>{!! __('mail.lifecycle.welcome.trial', ['days' => (int) config('plans.trial_days', 14)]) !!}</p>
@endsection
