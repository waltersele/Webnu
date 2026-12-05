<h3>{{ __('mail.reservation.heading') }}</h3>

<p><b>{{ __('mail.reservation.date') }}:</b> {{ $date }} {{ $hour }}</p>

<p><b>{{ __('mail.reservation.name') }}:</b> {{ $name }}</p>

<p><b>{{ __('mail.reservation.phone') }}:</b> {{ $phone }}</p>

<p><b>{{ __('mail.reservation.email') }}:</b> {{ $email }}</p>
@if(!empty($party_size))
<p><b>{{ __('mail.reservation.party_size') }}:</b> {{ $party_size }}</p>
@endif
@if(!empty($notes))
<p><b>{{ __('mail.reservation.notes') }}:</b> {{ $notes }}</p>
@endif
@if(!empty($marketing_opt_out))
<p>{{ __('mail.reservation.marketing_opt_out') }}</p>
@endif
