@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.subscription_started.title'))

@section('content')
    <h1>{{ __('mail.lifecycle.subscription_started.heading') }}</h1>
    <p>{{ ! empty($context['plan']) ? __('mail.lifecycle.subscription_started.body_plan', ['plan' => $context['plan']]) : __('mail.lifecycle.subscription_started.body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
