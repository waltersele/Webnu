@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.carta_inactive.title'))

@section('content')
    <h1>{{ __('mail.lifecycle.carta_inactive.heading') }}</h1>
    <p>{{ __('mail.lifecycle.carta_inactive.body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
