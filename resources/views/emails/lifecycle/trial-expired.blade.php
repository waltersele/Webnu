@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.trial_expired.title'))

@section('content')
    <h1>{{ __('mail.lifecycle.trial_expired.heading') }}</h1>
    <p>{{ __('mail.lifecycle.trial_expired.body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
