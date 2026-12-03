@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.win_back.title'))

@section('content')
    <h1>{{ __('mail.lifecycle.win_back.heading') }}</h1>
    <p>{{ __('mail.lifecycle.win_back.body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
