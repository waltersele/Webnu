<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $registration->restaurant_name }} — Vista previa Webnu</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 720px; margin: 0 auto; padding: 24px 16px 48px; }
        h1 { font-size: 1.5rem; margin: 0 0 8px; }
        .badge { display: inline-block; background: #e6f1fb; color: #2563eb; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 999px; margin-bottom: 20px; }
        section { margin-bottom: 28px; }
        h2 { font-size: 1.1rem; border-bottom: 2px solid #378add; padding-bottom: 6px; }
        .dish { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #e2e8f0; }
        .dish img { width: 72px; height: 72px; object-fit: cover; border-radius: 8px; flex-shrink: 0; }
        .price { font-weight: 600; color: #378add; }
        .muted { color: #64748b; font-size: 14px; }
        .allergens { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
        .allergens span { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; color: #475569; background: #f1f5f9; border-radius: 999px; padding: 2px 8px 2px 3px; }
        .allergens img { width: 18px; height: 18px; }
        .kind { font-size: 13px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #64748b; margin: 32px 0 12px; }
        .menu-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 16px; }
        .menu-card header { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap; }
        .menu-card h3 { margin: 0; font-size: 1.1rem; }
        .menu-card h4 { margin: 14px 0 4px; font-size: .95rem; color: #334155; }
        .menu-card ul { margin: 0; padding-left: 18px; }
        .menu-card li { padding: 2px 0; }
    </style>
</head>
<body>
<div class="wrap">
    @php
        $allergenSlugs = collect(config('allergens.catalog', []))->mapWithKeys(fn ($a, $slug) => [mb_strtolower($a['name']) => $slug]);
    @endphp
    <span class="badge">Vista previa — Pre-Alta</span>
    <h1>{{ $registration->restaurant_name }}</h1>
    <p class="muted">Esta carta está pendiente de activación. Caduca el {{ $registration->expires_at->format('d/m/Y') }}.</p>

    @if(!empty($menus) && !empty($sections))
        <p class="kind">Carta</p>
    @endif
    @foreach($sections as $si => $section)
        <section>
            <h2>{{ $section['name'] }}</h2>
            @foreach($section['products'] ?? [] as $pi => $product)
                @php
                    $stagingKey = "s{$si}_p{$pi}";
                    $stagingPath = $product['_staging_image'] ?? ($manifest[$stagingKey] ?? null);
                    $imgUrl = $stagingPath
                        ? $mediaBaseUrl . '?path=' . urlencode($stagingPath)
                        : null;
                @endphp
                <article class="dish">
                    @if($imgUrl)
                        <img src="{{ $imgUrl }}" alt="">
                    @endif
                    <div>
                        <strong>{{ $product['name'] }}</strong>
                        @if(!empty($product['description']))
                            <p class="muted">{{ $product['description'] }}</p>
                        @endif
                        @if(!empty($product['price_unit']))
                            <p class="price">{{ $product['price_unit'] }} €</p>
                        @endif
                        @if(!empty($product['allergens']))
                            <div class="allergens" aria-label="Alérgenos">
                                @foreach($product['allergens'] as $allergen)
                                    @php $aSlug = $allergenSlugs[mb_strtolower((string) $allergen)] ?? null; @endphp
                                    <span>@if($aSlug)<img src="{{ asset('img/alergenos/' . $aSlug . '.svg') }}" alt="">@endif{{ $allergen }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>
    @endforeach

    @if(!empty($menus))
        <p class="kind">Menús</p>
        @foreach($menus as $menu)
            <div class="menu-card">
                <header>
                    <h3>{{ $menu['name'] }}</h3>
                    @if(!empty($menu['price']))
                        <span class="price">{{ $menu['price'] }} €</span>
                    @endif
                </header>
                @if(!empty($menu['subtitle']))
                    <p class="muted">{{ $menu['subtitle'] }}</p>
                @endif
                @foreach($menu['sections'] ?? [] as $menuSection)
                    <h4>{{ $menuSection['name'] }}</h4>
                    <ul>
                        @foreach($menuSection['items'] ?? [] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endforeach
                @if(!empty($menu['includes']))
                    <p class="muted">Incluye: {{ $menu['includes'] }}</p>
                @endif
            </div>
        @endforeach
    @endif
</div>
</body>
</html>
