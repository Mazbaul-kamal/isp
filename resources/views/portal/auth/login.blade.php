@extends('layouts.portal', ['guest' => true])
@section('title', __('Sign in'))

@section('content')
    <div class="card mt-3">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">{{ __('My internet account') }}</h1>
            <p class="text-body-secondary mb-4">{{ __('See your package, bills and complaints, and pay with bKash or Nagad.') }}</p>
            <form method="POST" action="{{ route('portal.login.send') }}" novalidate>
                @csrf
                <x-form.input name="login" :label="__('Mobile number or customer ID')" icon="person" required autofocus autocomplete="username" inputmode="text" placeholder="01XXXXXXXXX"
                    :help="__('You can also use your PPPoE username. We will send a code by SMS to the mobile number we have on file.')" />
                <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Send code') }} <i class="bi bi-arrow-right"></i></button>
            </form>
        </div>
    </div>
@endsection
