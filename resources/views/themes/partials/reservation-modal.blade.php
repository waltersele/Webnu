{{-- Reserva de mesa desde la carta. HTML nativo (<dialog>), sin Bootstrap: sirve en todas las plantillas. --}}
@if(($company->reservation ?? false) && empty($showSuspendedOverlay))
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
    .wn-res-fab{position:fixed;right:16px;bottom:16px;z-index:1040;display:inline-flex;align-items:center;gap:8px;min-height:48px;padding:0 20px;border:0;border-radius:999px;background:#111;color:#fff;font:inherit;font-size:16px;font-weight:600;box-shadow:0 6px 20px rgba(0,0,0,.25);cursor:pointer}
    .wn-res-fab:focus-visible,.wn-res-dialog button:focus-visible,.wn-res-dialog input:focus-visible,.wn-res-dialog textarea:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
    .wn-res-dialog{width:min(440px,calc(100vw - 32px));max-height:calc(100vh - 32px);padding:0;border:0;border-radius:16px;color:#111;background:#fff;box-shadow:0 20px 60px rgba(0,0,0,.35)}
    .wn-res-dialog::backdrop{background:rgba(0,0,0,.55)}
    .wn-res-dialog form{display:flex;flex-direction:column;gap:12px;padding:20px}
    .wn-res-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
    .wn-res-head h2{margin:0;font-size:20px;font-weight:700}
    .wn-res-head p{margin:4px 0 0;font-size:14px;color:#555}
    .wn-res-close{flex:none;width:44px;height:44px;border:0;border-radius:10px;background:#f1f1f1;color:#111;font-size:22px;line-height:1;cursor:pointer}
    .wn-res-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .wn-res-dialog label{display:flex;flex-direction:column;gap:4px;font-size:14px;font-weight:600}
    .wn-res-dialog input,.wn-res-dialog textarea{min-height:44px;padding:8px 12px;border:1px solid #bbb;border-radius:10px;font:inherit;font-size:16px;font-weight:400;color:#111;background:#fff;box-sizing:border-box;width:100%}
    .wn-res-dialog textarea{min-height:72px;resize:vertical}
    .wn-res-dialog [hidden]{display:none!important}
    .wn-res-times{display:flex;flex-wrap:wrap;gap:8px}
    .wn-res-times button{min-width:72px;min-height:44px;border:1px solid #bbb;border-radius:10px;background:#fff;color:#111;font:inherit;font-size:15px;font-weight:600;cursor:pointer}
    .wn-res-times button[aria-pressed="true"]{background:#111;border-color:#111;color:#fff}
    .wn-res-note{margin:0;font-size:14px;color:#555}
    .wn-res-call{display:inline-flex;align-items:center;min-height:44px;margin-top:4px;padding:0 16px;border:1px solid #111;border-radius:10px;color:#111;font-weight:600;text-decoration:none}
    .wn-res-send:disabled{opacity:.5;cursor:not-allowed}
    .wn-res-send{min-height:48px;border:0;border-radius:12px;background:#111;color:#fff;font:inherit;font-size:16px;font-weight:600;cursor:pointer}
    .wn-res-toast{position:fixed;left:16px;right:16px;bottom:80px;z-index:1041;max-width:480px;margin:0 auto;padding:14px 16px;border-radius:12px;font-size:15px;box-shadow:0 6px 20px rgba(0,0,0,.25)}
    .wn-res-toast.is-ok{background:#e7f6ee;color:#0f5132}
    .wn-res-pay{display:flex;align-items:center;justify-content:center;min-height:44px;margin-top:10px;border-radius:10px;background:#0f5132;color:#fff;font-weight:600;text-decoration:none}
    .wn-res-pay:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
    .wn-res-toast.is-ko{background:#fdecec;color:#842029}
</style>

<button type="button" class="wn-res-fab" data-wn-res-open aria-haspopup="dialog" aria-controls="wn-res-dialog">{{ $wnRes('cta') }}</button>

@if($wnResOk || $wnResKo)
    <div class="wn-res-toast {{ $wnResOk ? 'is-ok' : 'is-ko' }}" role="status">
        {{ $wnResOk ?: $wnResKo }}
        @if($wnResOk && $wnResPay)
            <a class="wn-res-pay" href="{{ $wnResPay }}" rel="noopener">{{ $wnRes('pay') }}</a>
        @endif
    </div>
@endif

<dialog id="wn-res-dialog" class="wn-res-dialog" aria-labelledby="wn-res-title">
    <form action="{{ route('table_reservation') }}" method="POST">
        @csrf
        <input type="hidden" name="company_id" value="{{ $company->id }}">
        <input type="hidden" name="locale" value="{{ $wnResLocale }}">
        <input type="hidden" name="form_id" value="{{ \Illuminate\Support\Str::uuid() }}">
        <div class="wn-res-head">
            <div>
                <h2 id="wn-res-title">{{ $wnRes('title') }}</h2>
                <p>{{ $wnRes('intro') }}</p>
            </div>
            <button type="button" class="wn-res-close" data-wn-res-close aria-label="{{ $wnRes('close') }}">&times;</button>
        </div>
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
            <input type="tel" name="phone" autocomplete="tel" required>
        </label>
        <label>{{ $wnRes('name') }}
            <input type="text" name="name" autocomplete="name" required>
        </label>
        <label>{{ $wnRes('email') }}
            <input type="email" name="email" autocomplete="email">
        </label>
        <label>{{ $wnRes('notes') }}
            <textarea name="notes" maxlength="1000"></textarea>
        </label>
        <button type="submit" class="wn-res-send" data-wn-res-send>{{ $wnRes('send') }}</button>
    </form>
</dialog>

<script>
(function () {
    var dialog = document.getElementById('wn-res-dialog');
    if (!dialog) { return; }
    document.body.appendChild(dialog);
    var open = function () {
        if (typeof dialog.showModal === 'function') { dialog.showModal(); } else { dialog.setAttribute('open', ''); }
    };
    var close = function () {
        if (typeof dialog.close === 'function') { dialog.close(); } else { dialog.removeAttribute('open'); }
    };
    document.querySelectorAll('[data-wn-res-open]').forEach(function (el) { el.addEventListener('click', open); });
    dialog.querySelector('[data-wn-res-close]').addEventListener('click', close);
    dialog.addEventListener('click', function (e) { if (e.target === dialog) { close(); } });
@if($wnResLive)

    // Horas libres desde SHOOW. Si no responde, se queda el campo de hora libre.
    var form = dialog.querySelector('form');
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
@endif
