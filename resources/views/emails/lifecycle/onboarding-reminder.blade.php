@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.onboarding_reminder.title'))

@section('content')
    <h1>{{ __('mail.lifecycle.onboarding_reminder.heading') }}</h1>
    <p>{{ __('mail.lifecycle.onboarding_reminder.body', ['step' => ! empty($context['step']) ? __('mail.lifecycle.onboarding_reminder.step', ['step' => $context['step']]) : '']) }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
