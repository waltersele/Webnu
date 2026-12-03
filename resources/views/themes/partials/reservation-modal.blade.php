{{-- Reserva de mesa desde la carta. HTML nativo (<dialog>), sin Bootstrap: sirve en todas las plantillas. --}}
@if(($company->reservation ?? false) && empty($showSuspendedOverlay))
@php
    $wnResLocale = $menuLocale ?? $pageLocale ?? app()->getLocale();
    $wnResLabels = app(\App\Services\MenuLocaleService::class);
    $wnRes = fn (string $key) => $wnResLabels->uiLabel('reservation_' . $key, $wnResLocale);
    $wnResOk = session('table-reservation-ok');
    $wnResKo = session('table-reservation-failure');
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
    .wn-res-send{min-height:48px;border:0;border-radius:12px;background:#111;color:#fff;font:inherit;font-size:16px;font-weight:600;cursor:pointer}
    .wn-res-toast{position:fixed;left:16px;right:16px;bottom:80px;z-index:1041;max-width:480px;margin:0 auto;padding:14px 16px;border-radius:12px;font-size:15px;box-shadow:0 6px 20px rgba(0,0,0,.25)}
    .wn-res-toast.is-ok{background:#e7f6ee;color:#0f5132}
    .wn-res-toast.is-ko{background:#fdecec;color:#842029}
</style>

<button type="button" class="wn-res-fab" data-wn-res-open aria-haspopup="dialog" aria-controls="wn-res-dialog">{{ $wnRes('cta') }}</button>

@if($wnResOk || $wnResKo)
    <div class="wn-res-toast {{ $wnResOk ? 'is-ok' : 'is-ko' }}" role="status">{{ $wnResOk ?: $wnResKo }}</div>
@endif

<dialog id="wn-res-dialog" class="wn-res-dialog" aria-labelledby="wn-res-title">
    <form action="{{ route('table_reservation') }}" method="POST">
        @csrf
        <input type="hidden" name="company_id" value="{{ $company->id }}">
        <input type="hidden" name="locale" value="{{ $wnResLocale }}">
        <div class="wn-res-head">
            <div>
                <h2 id="wn-res-title">{{ $wnRes('title') }}</h2>
                <p>{{ $wnRes('intro') }}</p>
            </div>
            <button type="button" class="wn-res-close" data-wn-res-close aria-label="{{ $wnRes('close') }}">&times;</button>
        </div>
        <div class="wn-res-grid">
            <label>{{ $wnRes('date') }}
                <input type="date" name="date" min="{{ now()->toDateString() }}" required>
            </label>
            <label>{{ $wnRes('time') }}
                <input type="time" name="hour" required>
            </label>
        </div>
        <div class="wn-res-grid">
            <label>{{ $wnRes('people') }}
                <input type="number" name="party_size" min="1" max="500" value="2" inputmode="numeric">
            </label>
            <label>{{ $wnRes('phone') }}
                <input type="tel" name="phone" autocomplete="tel" required>
            </label>
        </div>
        <label>{{ $wnRes('name') }}
            <input type="text" name="name" autocomplete="name" required>
        </label>
        <label>{{ $wnRes('email') }}
            <input type="email" name="email" autocomplete="email">
        </label>
        <label>{{ $wnRes('notes') }}
            <textarea name="notes" maxlength="1000"></textarea>
        </label>
        <button type="submit" class="wn-res-send">{{ $wnRes('send') }}</button>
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
})();
</script>
@endif
