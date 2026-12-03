@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.feature_nudge.title'))

@section('content')
@php
    $nudgeSubject = ! empty($context['subject_key']) ? __($context['subject_key']) : ($context['subject'] ?? __('mail.lifecycle.feature_nudge.heading'));
    $nudgeBody = ! empty($context['body_key']) ? __($context['body_key']) : ($context['body'] ?? __('mail.lifecycle.feature_nudge.body'));
@endphp
    <h1>{{ $nudgeSubject }}</h1>
    <p>{{ $nudgeBody }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
