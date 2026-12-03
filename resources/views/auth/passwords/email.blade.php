@extends('layouts.auth-materio')

@section('title', __('account.forgot.title'))

@section('content')
    <a href="{{ route('login') }}" class="webnu-auth-back">
        <i class="icon-base ri ri-arrow-left-s-line"></i> {{ __('account.back_to_login') }}
    </a>

    <div class="card webnu-auth-card">
        <div class="card-body">
            <h1 class="webnu-auth-heading">{{ __('account.forgot.title') }}</h1>

            @if (session('status'))
                <div class="alert alert-success" role="alert">{{ session('status') }}</div>
            @else
                <p class="webnu-auth-subheading">{{ __('account.forgot.subtitle') }}</p>

                <form method="POST" action="{{ route('password.email') }}" class="webnu-auth-form">
                    @csrf

                    <div class="mb-4">
                        <label for="email" class="form-label">{{ __('account.email') }}</label>
                        <div class="input-group input-group-merge @error('email') has-validation @enderror">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                placeholder="{{ __('account.email_placeholder') }}"
                                required
                                autocomplete="email"
                                autofocus
                            >
                            <span class="input-group-text"><i class="icon-base ri ri-mail-line"></i></span>
                            @error('email')
                                <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary d-grid w-100 waves-effect waves-light">
                        {{ __('account.forgot.submit') }}
                    </button>
                </form>
            @endif

            <div class="webnu-auth-footer-links">
                <a href="{{ route('login') }}">{{ __('account.back_to_login') }}</a>
            </div>
        </div>
    </div>
@endsection
