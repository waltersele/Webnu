<h3>Reserva de mesa recibida desde webnu.es</h3>

<p><b>Fecha:</b> {{ $date }} {{ $hour }}</p>

<p><b>Nombre:</b> {{ $name }}</p>

<p><b>Teléfono:</b> {{ $phone }}</p>

<p><b>Email:</b> {{ $email }}</p>
@if(!empty($party_size))
<p><b>Personas:</b> {{ $party_size }}</p>
@endif
@if(!empty($notes))
<p><b>Notas:</b> {{ $notes }}</p>
@endif
