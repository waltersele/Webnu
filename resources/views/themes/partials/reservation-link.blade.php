{{-- Enlace discreto a la página de reservas (/{slug}/reservar). La carta no lleva formulario: se lee en la mesa. --}}
@if(($company->reservation ?? false) && empty($showSuspendedOverlay) && filled($company->slug))
    @php
        $wnResLinkLocale = $menuLocale ?? null;
        $wnResLinkUrl = route('public.company.reservation', array_filter(['companySlug' => $company->slug, 'lang' => $wnResLinkLocale]));
        $wnResLinkLabel = app(\App\Services\MenuLocaleService::class)->uiLabel('reservation_cta', $wnResLinkLocale ?? 'es');
    @endphp
    <a href="{{ $wnResLinkUrl }}" class="wn-res-link{{ isset($linkClass) ? ' ' . $linkClass : '' }}" data-wn-res-link>@if(!empty($withIcon))@include('themes.partials.icons.svg-clock') @endif{{ $wnResLinkLabel }}</a>
@endif
