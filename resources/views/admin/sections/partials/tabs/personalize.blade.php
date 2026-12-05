@php
    $pf = $planFeatures ?? [];
    $plans = app(\App\Services\UserPlanService::class);
    $user = auth()->user();
    $canTvpik = $pf['tvpik'] ?? $plans->canUseTvpik($user);
    $tvpikLinksCount = $canTvpik
        ? \App\TvpikScreenLink::where('company_id', $company->id)->count()
        : 0;

    $pdfMenuUrl = $company->menu_type_2_pdf
        ? url('img/' . ltrim($company->menu_type_2_pdf, '/')) . '?v=' . optional($company->updated_at)->timestamp
        : null;
    $isPdfMenu = (int) $company->menu_type === 2;
    $hasTranslation = $pf['translation'] ?? true;
    $languagesUrl = route('admin.companies.languages', $company);
@endphp

<div class="wn-personalize-panel">

    <div class="wn-personalize-card">
        <h6 class="mb-1"><i class="ri ri-restaurant-line text-primary me-1"></i> Tipo de carta pública</h6>
        <p class="text-muted small mb-3">Elige cómo verán tu carta los clientes.</p>
        <div class="webnu-menu-type" role="radiogroup" aria-label="Tipo de carta">
            <label class="webnu-menu-type__option {{ $company->menu_type == 1 ? 'is-active' : '' }}" for="menu-type-custom">
                <input type="radio" class="d-none" id="menu-type-custom" name="menu_type" value="menu_type_custom" {{ $company->menu_type == 1 ? 'checked' : '' }}>
                <span class="webnu-menu-type__icon" aria-hidden="true"><i class="ri-layout-grid-line"></i></span>
                <span class="webnu-menu-type__copy">
                    <span class="webnu-menu-type__title">Carta digital</span>
                    <span class="webnu-menu-type__desc">Editas platos y secciones aquí.</span>
                </span>
            </label>
            <label class="webnu-menu-type__option {{ $company->menu_type == 2 ? 'is-active' : '' }}" for="menu-type-pdf">
                <input type="radio" class="d-none" id="menu-type-pdf" name="menu_type" value="menu_type_pdf" {{ $company->menu_type == 2 ? 'checked' : '' }}>
                <span class="webnu-menu-type__icon" aria-hidden="true"><i class="ri-file-pdf-line"></i></span>
                <span class="webnu-menu-type__copy">
                    <span class="webnu-menu-type__title">Carta PDF</span>
                    <span class="webnu-menu-type__desc">Muestra un PDF como carta.</span>
                </span>
            </label>
        </div>

        <div id="pdf-menu" data-pdf-url="{{ $pdfMenuUrl ?? '' }}" class="mt-4" style="{{ $isPdfMenu ? '' : 'display:none' }}">
            <strong class="d-block small mb-2">Subir PDF de la carta</strong>
            <div class="webnu-pdf-preview mb-3" id="pdf-menu-preview">
                @if($pdfMenuUrl)
                    <iframe id="pdf-preview-frame" src="{{ $pdfMenuUrl }}#toolbar=1&navpanes=0" title="Vista previa PDF" class="w-100" style="min-height:280px;border:0"></iframe>
                @else
                    <div class="webnu-pdf-preview__empty text-center py-4 border rounded">
                        <p class="text-muted small mb-0">Sube un PDF para mostrarlo como carta.</p>
                    </div>
                @endif
            </div>
            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.sections.updatepdfmenu') }}">
                @csrf
                @method('PUT')
                @if ($errors->has('pdf_menu_file') || $errors->has('menu_type'))
                    <div class="alert alert-danger py-2 px-3 small mb-2" role="alert">
                        {{ $errors->first('pdf_menu_file') ?: $errors->first('menu_type') }}
                    </div>
                @endif
                <div class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <input type="file"
                               accept=".pdf,application/pdf"
                               name="pdf_menu_file"
                               id="pdf-menu-file"
                               class="form-control form-control-sm {{ $errors->has('pdf_menu_file') ? 'is-invalid' : '' }}"
                               required>
                    </div>
                    <div class="col-md-4">
                        <input type="hidden" name="company_id" value="{{ $company->id }}">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Guardar PDF</button>
                    </div>
                </div>
                <p class="text-muted small mt-2 mb-0">Máximo 10 MB. Formato PDF.</p>
            </form>
        </div>
    </div>

    @if((int) $company->menu_type === 1)
        <div class="wn-personalize-card">
            <h6 class="mb-1"><i class="ri ri-heart-line text-primary me-1"></i> Lista de favoritos</h6>
            <p class="text-muted small mb-3">Los comensales marcan platos con un clic y muestran la lista al camarero (nombre en su idioma y en el de la carta).</p>
            <form method="POST" action="{{ route('admin.companies.update', $company) }}" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="studio_step" value="favorites">
                <div class="form-check form-switch mb-0">
                    <input type="checkbox"
                           class="form-check-input"
                           name="menu_favorites_enabled"
                           id="menu-favorites-enabled"
                           value="1"
                           @checked(old('menu_favorites_enabled', $company->menuFavoritesEnabled()))>
                    <label class="form-check-label" for="menu-favorites-enabled">Activar favoritos en la carta pública</label>
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm">Guardar</button>
            </form>
        </div>

        <div class="wn-personalize-card">
            <h6 class="mb-1"><i class="ri ri-star-line text-primary me-1"></i> Destacados del día</h6>
            <p class="text-muted small mb-3">Sube hasta 3 platos a la portada de tu carta.</p>
            @include('admin.sections.partials.daily-highlights-form', ['company' => $company])
        </div>
    @endif

    @if((int) $company->menu_type === 1 && isset($templates, $colorKeys, $fontKeys, $fonts, $themeSettings, $themePresets, $previewUrl))
        <div class="wn-personalize-card">
            <h6 class="mb-1"><i class="ri ri-palette-line text-primary me-1"></i> Diseño de la carta</h6>
            <p class="text-muted small mb-3">Plantilla, colores y tipografías de <strong>{{ $company->name }}</strong>. La vista previa se actualiza al instante.</p>

            <form method="POST" action="{{ route('admin.companies.update', $company) }}" id="company-studio-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="studio_step" id="studio-step-input" value="design">

                <div class="row g-4 wn-studio-layout wn-studio-layout--embedded">
                    <div class="col-lg-7">
                        @include('admin.companies.partials.studio-step-design', ['asStudioStep' => false])
                    </div>
                    <div class="col-lg-5">
                        @include('admin.companies.partials.studio-preview')
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-save-line me-1"></i> Guardar diseño
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="wn-personalize-card h-100 d-flex flex-column">
                <h6 class="mb-1"><i class="ti ti-device-tv text-primary me-1"></i> Pantallas TV (TVPik)@unless($canTvpik) <span class="badge bg-label-warning ms-1">Próximamente</span>@endunless</h6>
                <p class="text-muted small mb-3">{{ $canTvpik ? 'Publica tu carta en pantallas dentro del local.' : 'Estamos preparando TVPik: tu carta en las pantallas del local. Llegará primero al plan Plus.' }}</p>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-auto">
                    <div>
                        @if($canTvpik && $tvpikLinksCount > 0)
                            <strong class="d-block">{{ $tvpikLinksCount }} pantalla(s)</strong>
                            <span class="text-muted small">vinculadas a esta carta</span>
                        @else
                            <strong class="d-block">Sin pantallas vinculadas</strong>
                            <span class="text-muted small">{{ $canTvpik ? 'Publica esta carta en TV' : 'Aún no disponible' }}</span>
                        @endif
                    </div>
                    <div class="d-flex gap-2">
                        @component('admin.partials.plan-gated-action', [
                            'feature' => 'tvpik',
                            'enabled' => $canTvpik,
                            'planLabel' => 'Plus',
                            'element' => 'a',
                            'href' => route('admin.tvpik.index'),
                            'class' => 'btn btn-outline-primary btn-sm',
                        ])
                            Gestionar TVs
                        @endcomponent
                        @if($canTvpik && $tvpikLinksCount > 0)
                            <form method="POST" action="{{ route('admin.tvpik.publish-all') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">Republicar</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="wn-personalize-card h-100 d-flex flex-column">
                <h6 class="mb-1"><i class="ri ri-translate-2 text-primary me-1"></i> Idiomas</h6>
                <p class="text-muted small mb-3">Ofrece tu carta traducida automáticamente.</p>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-auto">
                    <div>
                        @if($hasTranslation)
                            <strong class="d-block">Disponible</strong>
                            <span class="text-muted small">Edita los idiomas en los que se muestra tu carta.</span>
                        @else
                            <strong class="d-block">Bloqueado</strong>
                            <span class="text-muted small">Disponible en el plan Plus.</span>
                        @endif
                    </div>
                    @component('admin.partials.plan-gated-action', [
                        'feature' => 'translation',
                        'enabled' => $hasTranslation,
                        'planLabel' => 'Plus',
                        'element' => 'a',
                        'href' => $languagesUrl,
                        'class' => 'btn btn-outline-primary btn-sm',
                        'fallbackHref' => $languagesUrl,
                    ])
                        <i class="ri ri-translate-2 me-1"></i> Gestionar idiomas
                        @unless($hasTranslation)<span class="badge bg-label-warning ms-2">Plus</span>@endunless
                    @endcomponent
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="wn-personalize-card h-100 d-flex flex-column">
                <h6 class="mb-1"><i class="ri ri-information-line text-primary me-1"></i> Datos del negocio</h6>
                <p class="text-muted small mb-3">Nombre, horario, dirección y datos visibles en la carta.</p>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-auto">
                    <div>
                        <strong class="d-block">{{ $company->name }}</strong>
                        <span class="text-muted small">Edita la ficha de tu restaurante.</span>
                    </div>
                    <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-outline-primary btn-sm">
                        <i class="ri ri-edit-line me-1"></i> Editar negocio
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>
