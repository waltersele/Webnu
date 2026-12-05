{{-- Formulario de reserva de mesa de la página /{slug}/reservar (la carta solo enlaza aquí). --}}
@php
    $wnResLocale = $menuLocale ?? $pageLocale ?? app()->getLocale();
    $wnResLabels = app(\App\Services\MenuLocaleService::class);
    $wnRes = fn (string $key) => $wnResLabels->uiLabel('reservation_' . $key, $wnResLocale);
    $wnResOk = session('table-reservation-ok');
    $wnResKo = session('table-reservation-failure');
    $wnResPay = session('table-reservation-pay');
    // Conectado a SHOOW: el formulario muestra las horas libres para la fecha y el grupo.
    $wnResLive = app(\App\Services\ShoowBookingClient::class)->isConnected($company);
    $wnResPhone = $company->phone ?: $company->mobile_phone;
    $wnResTexts = collect(['loading' => 'loading', 'full' => 'no_times', 'closed' => 'closed_day', 'party_too_large' => 'party_too_large', 'too_far' => 'too_far', 'too_soon' => 'too_soon'])
        ->map(fn ($key) => $wnRes($key))->all();
@endphp
<style>
    .wn-res-form button:focus-visible,.wn-res-form input:focus-visible,.wn-res-form textarea:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
    .wn-res-form{display:flex;flex-direction:column;gap:12px}
    .wn-res-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .wn-res-form label{display:flex;flex-direction:column;gap:4px;font-size:14px;font-weight:600}
    .wn-res-form input,.wn-res-form textarea{min-height:44px;padding:8px 12px;border:1px solid #bbb;border-radius:10px;font:inherit;font-size:16px;font-weight:400;color:#111;background:#fff;box-sizing:border-box;width:100%}
    .wn-res-form label.wn-res-check{flex-direction:row;align-items:flex-start;gap:10px;font-weight:400;cursor:pointer}
    .wn-res-form label.wn-res-check input{width:20px;height:20px;min-height:0;margin:2px 0 0;padding:0;flex:none}
    .wn-res-form textarea{min-height:72px;resize:vertical}
    .wn-res-form [hidden]{display:none!important}
    .wn-res-times{display:flex;flex-wrap:wrap;gap:8px}
    .wn-res-times button{min-width:72px;min-height:44px;border:1px solid #bbb;border-radius:10px;background:#fff;color:#111;font:inherit;font-size:15px;font-weight:600;cursor:pointer}
    .wn-res-times button[aria-pressed="true"]{background:#111;border-color:#111;color:#fff}
    .wn-res-note{margin:0;font-size:14px;color:#555}
    .wn-res-call{display:inline-flex;align-items:center;min-height:44px;margin-top:4px;padding:0 16px;border:1px solid #111;border-radius:10px;color:#111;font-weight:600;text-decoration:none}
    .wn-res-send:disabled{opacity:.5;cursor:not-allowed}
    .wn-res-send{min-height:48px;border:0;border-radius:12px;background:#111;color:#fff;font:inherit;font-size:16px;font-weight:600;cursor:pointer}
    .wn-res-toast{margin:0 0 16px;padding:14px 16px;border-radius:12px;font-size:15px}
    .wn-res-toast.is-ok{background:#e7f6ee;color:#0f5132}
    .wn-res-pay{display:flex;align-items:center;justify-content:center;min-height:44px;margin-top:10px;border-radius:10px;background:#0f5132;color:#fff;font-weight:600;text-decoration:none}
    .wn-res-pay:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
    .wn-res-toast.is-ko{background:#fdecec;color:#842029}
</style>

@if($wnResOk || $wnResKo)
    <div class="wn-res-toast {{ $wnResOk ? 'is-ok' : 'is-ko' }}" role="status">
        {{ $wnResOk ?: $wnResKo }}
        @if($wnResOk && $wnResPay)
            <a class="wn-res-pay" href="{{ $wnResPay }}" rel="noopener">{{ $wnRes('pay') }}</a>
        @endif
    </div>
@endif

<form id="wn-res-form" class="wn-res-form" action="{{ route('table_reservation') }}" method="POST">
    @csrf
    <input type="hidden" name="company_id" value="{{ $company->id }}">
    <input type="hidden" name="form_id" value="{{ \Illuminate\Support\Str::uuid() }}">
    <input type="hidden" name="locale" value="{{ $wnResLocale }}">
    <div class="wn-res-grid">
        <label>{{ $wnRes('date') }}
            <input type="date" name="date" min="{{ now()->toDateString() }}" required data-wn-res-date>
        </label>
        <label>{{ $wnRes('people') }}
            <input type="number" name="party_size" min="1" max="500" value="2" inputmode="numeric" required data-wn-res-party>
        </label>
    </div>
    <label data-wn-res-manual>{{ $wnRes('time') }}
        <input type="time" name="hour" required data-wn-res-hour>
    </label>
    @if($wnResLive)
        <div data-wn-res-live hidden>
            <p class="wn-res-note" id="wn-res-times-label">{{ $wnRes('pick_time') }}</p>
            <div class="wn-res-times" role="group" aria-labelledby="wn-res-times-label" data-wn-res-times></div>
            <p class="wn-res-note" role="status" aria-live="polite" data-wn-res-status></p>
            @if($wnResPhone)
                <a class="wn-res-call" href="tel:{{ preg_replace('/[^0-9+]/', '', $wnResPhone) }}" data-wn-res-call hidden>{{ $wnRes('call') }} {{ $wnResPhone }}</a>
            @endif
        </div>
    @endif
    <label>{{ $wnRes('phone') }}
        {{-- Cifras y separadores habituales; el servidor comprueba de 9 a 15 cifras. --}}
        <input type="tel" name="phone" autocomplete="tel" inputmode="tel" required pattern="[0-9+\s\(\)\.\-]{9,25}" maxlength="25" value="{{ old('phone') }}" data-wn-res-invalid="{{ $wnRes('invalid_phone') }}">
    </label>
    <label>{{ $wnRes('name') }}
        <input type="text" name="name" autocomplete="name" required value="{{ old('name') }}">
    </label>
    <label>{{ $wnRes('email') }}
        <input type="email" name="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" data-wn-res-invalid="{{ $wnRes('invalid_email') }}">
    </label>
    <label>{{ $wnRes('notes') }}
        <textarea name="notes" maxlength="1000">{{ old('notes') }}</textarea>
    </label>
    <label class="wn-res-check">
        <input type="checkbox" name="marketing_opt_out" value="1" @checked(old('marketing_opt_out'))>
        <span>{{ $wnRes('marketing_opt_out') }}</span>
    </label>
    <button type="submit" class="wn-res-send" data-wn-res-send>{{ $wnRes('send') }}</button>
</form>

<script>
(function () {
    var form = document.getElementById('wn-res-form');
    if (!form) { return; }

    // Teléfono y email (si lo rellena): el aviso del navegador en el idioma de la carta.
    form.querySelectorAll('[data-wn-res-invalid]').forEach(function (input) {
        input.addEventListener('invalid', function () {
            if (input.validity.patternMismatch || input.validity.typeMismatch) {
                input.setCustomValidity(input.getAttribute('data-wn-res-invalid'));
            }
        });
        input.addEventListener('input', function () { input.setCustomValidity(''); });
    });
@if($wnResLive)

    // Horas libres desde SHOOW. Si no responde, se queda el campo de hora libre.
    var dateInput = form.querySelector('[data-wn-res-date]');
    var partyInput = form.querySelector('[data-wn-res-party]');
    var hourInput = form.querySelector('[data-wn-res-hour]');
    var manual = form.querySelector('[data-wn-res-manual]');
    var live = form.querySelector('[data-wn-res-live]');
    var timesBox = form.querySelector('[data-wn-res-times]');
    var statusBox = form.querySelector('[data-wn-res-status]');
    var send = form.querySelector('[data-wn-res-send]');
    var texts = @json($wnResTexts);
    var call = form.querySelector('[data-wn-res-call]');
    var fill = function (text, limits) {
        return text.replace(':max', limits.max_party || '').replace(':days', limits.max_days_ahead || '').replace(':hours', limits.min_notice_hours || '');
    };
    // Límites del restaurante en los propios campos (grupo máximo, último día reservable).
    var applyLimits = function (limits) {
        if (!limits) { return; }
        if (limits.max_party) { partyInput.max = limits.max_party; }
        if (limits.max_days_ahead) {
            var last = new Date();
            last.setDate(last.getDate() + Number(limits.max_days_ahead));
            dateInput.max = last.toISOString().slice(0, 10);
        }
    };
    var endpoint = @json(route('table_reservation.availability'));
    var companyId = @json($company->id);
    var pending = 0;

    var useManual = function () {
        live.hidden = true;
        manual.hidden = false;
        hourInput.required = true;
        send.disabled = false;
    };

    var pick = function (button) {
        timesBox.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
        button.setAttribute('aria-pressed', 'true');
        hourInput.value = button.textContent;
        send.disabled = false;
    };

    var load = function () {
        if (!dateInput.value) { return; }
        var ticket = ++pending;
        var params = new URLSearchParams({ company_id: companyId, date: dateInput.value, party_size: partyInput.value || '' });
        manual.hidden = true;
        hourInput.required = false;
        hourInput.value = '';
        live.hidden = false;
        timesBox.innerHTML = '';
        statusBox.textContent = texts.loading;
        send.disabled = true;
        if (call) { call.hidden = true; }

        fetch(endpoint + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (data) {
                if (ticket !== pending) { return; }
                if (!data.connected) { useManual(); return; }
                applyLimits(data.limits);
                if (!data.open || !data.times.length) {
                    var reason = data.reason || (data.open ? 'full' : 'closed');
                    statusBox.textContent = fill(texts[reason] || texts.full, data.limits || {});
                    if (call && (reason === 'party_too_large' || reason === 'full')) { call.hidden = false; }
                    return;
                }
                statusBox.textContent = '';
                data.times.forEach(function (time) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = time;
                    b.setAttribute('aria-pressed', 'false');
                    b.addEventListener('click', function () { pick(b); });
                    timesBox.appendChild(b);
                });
            })
            .catch(function () { if (ticket === pending) { useManual(); } });
    };

    dateInput.addEventListener('change', load);
    partyInput.addEventListener('change', load);
@endif
})();
</script>
