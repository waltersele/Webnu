@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.qr_on_table.title'))

@section('content')
    <h1>{{ __('mail.lifecycle.qr_on_table.heading') }}</h1>
    <p>{{ __('mail.lifecycle.qr_on_table.body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
