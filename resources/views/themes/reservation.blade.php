@php
    $wnLabels = app(\App\Services\MenuLocaleService::class);
    $wnSay = fn (string $key) => $wnLabels->uiLabel('reservation_' . $key, $menuLocale);
    $wnLogo = $company->logo ? URL::to('/') . '/img/' . $company->logo : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $menuLocale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $wnSay('title') }} · {{ $company->name }}</title>
    <meta name="description" content="{{ $wnSay('intro') }}">
    <link rel="canonical" href="{{ route('public.company.reservation', ['companySlug' => $company->slug]) }}">
    <link rel="icon" type="image/png" href="{{ \App\PlatformSetting::brandUrl('favicon') }}">
    <style>
        :root{color-scheme:light}
        *{box-sizing:border-box}
        body{margin:0;background:#f5f5f4;color:#111;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;line-height:1.4}
        .wn-res-page{max-width:480px;margin:0 auto;padding:24px 16px 40px}
        .wn-res-brand{display:flex;flex-direction:column;align-items:center;gap:10px;margin-bottom:20px;text-align:center}
        .wn-res-brand img{display:block;max-height:80px;max-width:min(240px,70vw);width:auto;height:auto;object-fit:contain;border-radius:10px}
        .wn-res-brand h1{margin:0;font-size:22px;font-weight:700}
        .wn-res-card{padding:20px;border-radius:16px;background:#fff;box-shadow:0 4px 20px rgba(0,0,0,.06)}
        .wn-res-card h2{margin:0;font-size:20px;font-weight:700}
        .wn-res-card > p{margin:4px 0 16px;font-size:14px;color:#555}
        .wn-res-back{display:inline-flex;align-items:center;min-height:44px;margin-top:16px;color:#111;font-weight:600}
        .wn-res-back:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
        .wn-res-foot{margin-top:24px;font-size:12px;color:#777;text-align:center}
        .wn-res-foot a{color:inherit}
    </style>
</head>
<body>
<main class="wn-res-page">
    <header class="wn-res-brand">
        @if($wnLogo)
            <img src="{{ $wnLogo }}" alt="{{ $company->name }}">
        @endif
        <h1>{{ $company->name }}</h1>
    </header>

    <section class="wn-res-card" aria-labelledby="wn-res-title">
        <h2 id="wn-res-title">{{ $wnSay('title') }}</h2>
        <p>{{ $wnSay('intro') }}</p>
        @include('themes.partials.reservation-form')
    </section>

    <a class="wn-res-back" href="{{ $menuUrl }}">← {{ $wnSay('back') }}</a>

    @if(!empty($showWebnuBadge))
        <p class="wn-res-foot"><a href="https://webnu.es" rel="noopener">Webnu</a></p>
    @endif
</main>
</body>
</html>
