@extends('emails.subscriptions._layout')

@section('title', __('mail.lifecycle.carta_published.title'))

@section('content')
    <h1>{{ __('mail.lifecycle.carta_published.heading') }}</h1>
    <p>{{ !empty($context['company_name']) ? __('mail.lifecycle.carta_published.visible_named', ['company' => $context['company_name']]) : __('mail.lifecycle.carta_published.visible') }} {{ __('mail.lifecycle.carta_published.body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
    </div>
@endsection
