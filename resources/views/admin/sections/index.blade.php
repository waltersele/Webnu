@extends('admin.layout')

@section('page_title', 'Mi Carta')
@section('page_subtitle', 'Gestiona secciones y platos de ' . $company->name)

@section('page_actions')
    <iframe src="{{ $company->publicUrl() }}" style="display:none" name="printMenu"></iframe>

    <div class="wn-page-status {{ $company->enabled ? 'is-published' : 'is-draft' }}" data-company-toggle-scope>
        <label class="wn-page-status__toggle" title="{{ $company->enabled ? 'Despublicar carta' : 'Publicar carta' }}">
            <input type="checkbox"
                   class="wn-page-status__input"
                   data-company-toggle
                   data-url="{{ route('admin.companies.toggle-enabled', $company) }}"
                   data-token="{{ csrf_token() }}"
                   data-label-on="Publicada"
                   data-label-off="Borrador"
                   data-sub-on="Visible para tus clientes"
                   data-sub-off="No accesible públicamente"
                   {{ $company->enabled ? 'checked' : '' }}>
            <span class="wn-page-status__switch" aria-hidden="true"></span>
            <span class="wn-page-status__text">
                <strong data-company-toggle-status>{{ $company->enabled ? 'Publicada' : 'Borrador' }}</strong>
                <small data-company-toggle-sub>{{ $company->enabled ? 'Visible para tus clientes' : 'No accesible públicamente' }}</small>
            </span>
        </label>
    </div>
@endsection

@section('content')
@php
    $ut = $upgradeTriggers ?? [];
    $showLangBanner = ! ($planFeatures['translation'] ?? true) && ($ut['show_language_trigger'] ?? false);
    $bannerCopy = $ut['copy']['translation_banner']['body'] ?? ($ut['copy']['translation_banner'] ?? 'Activa idiomas en tu carta con Pro.');
@endphp
@if ($showLangBanner)
    <div class="mb-3">
        @include('admin.partials.upgrade-teaser-inline', [
            'trigger' => 'translation',
            'icon' => 'ri-global-line',
            'title' => 'Clientes internacionales',
            'text' => $bannerCopy,
            'tier' => 'Pro',
            'cta' => 'Activar idiomas · Pro',
        ])
    </div>
@endif

@if (($hiddenVideos ?? 0) > 0)
    <div class="alert alert-warning d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3" data-wn-hidden-videos>
        <span style="color:#4a3500">
            <i class="ri ri-video-off-line me-1" aria-hidden="true"></i>
            <strong>{{ $hiddenVideos === 1 ? 'Tienes 1 plato con vídeo' : 'Tienes ' . $hiddenVideos . ' platos con vídeo' }}</strong>
            que tus clientes no ven: los vídeos son de Pro. Están guardados y vuelven a verse en cuanto mejoras tu plan.
        </span>
        <a href="{{ route('admin.settings', ['tab' => 'plan']) }}" class="btn btn-warning btn-sm text-nowrap" style="text-transform:none">Recuperar mis vídeos con Pro</a>
    </div>
@endif

@if (! empty($firstDish))
    @include('admin.sections.partials.first-dish-nudge', ['firstDish' => $firstDish])
@endif

<div class="wn-mi-carta" data-mi-carta>
    <nav class="wn-tab-bar" role="tablist" aria-label="Secciones de Mi Carta">
        <button type="button"
                class="wn-tab-bar__btn is-active"
                data-tab-target="platos"
                role="tab"
                aria-selected="true"
                aria-controls="wn-tab-platos"
                title="Platos de la carta">
            <i class="ri ri-restaurant-2-line"></i>
            <span class="wn-tab-bar__label">Platos de la carta</span>
        </button>
        <button type="button"
                class="wn-tab-bar__btn"
                data-tab-target="personalizacion"
                role="tab"
                aria-selected="false"
                aria-controls="wn-tab-personalizacion"
                title="Personalización">
            <i class="ri ri-palette-line"></i>
            <span class="wn-tab-bar__label">Personalización</span>
        </button>
        <button type="button"
                class="wn-tab-bar__btn"
                data-tab-target="compartir"
                role="tab"
                aria-selected="false"
                aria-controls="wn-tab-compartir"
                title="Compartir y opciones">
            <i class="ri ri-share-forward-line"></i>
            <span class="wn-tab-bar__label">Compartir y opciones</span>
        </button>
        <button type="button"
                class="wn-tab-bar__btn"
                data-tab-target="traducciones"
                role="tab"
                aria-selected="false"
                aria-controls="wn-tab-traducciones"
                title="Traducciones">
            <i class="ri ri-translate-2"></i>
            <span class="wn-tab-bar__label">Traducciones</span>
        </button>
    </nav>

    <section id="wn-tab-platos" class="wn-tab-panel is-active" data-tab="platos" role="tabpanel" aria-labelledby="wn-tab-platos">
        @include('admin.sections.partials.menu-page-content')
    </section>

    <section id="wn-tab-personalizacion" class="wn-tab-panel" data-tab="personalizacion" role="tabpanel" aria-labelledby="wn-tab-personalizacion">
        @include('admin.sections.partials.tabs.personalize', ['company' => $company])
    </section>

    <section id="wn-tab-compartir" class="wn-tab-panel" data-tab="compartir" role="tabpanel" aria-labelledby="wn-tab-compartir">
        @include('admin.sections.partials.tabs.share', ['company' => $company])
    </section>

    <section id="wn-tab-traducciones" class="wn-tab-panel" data-tab="traducciones" role="tabpanel" aria-labelledby="wn-tab-traducciones">
        @include('admin.sections.partials.tabs.translations', ['company' => $company])
    </section>
</div>

<div class="webnu-menu-modals">
        <div class="modal fade" id="modal-add-section">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Nueva sección</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.sections.store') }}">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label>Nombre</label>
                                <input type="text" name="name" autofocus value="{{ old('name') }}" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" placeholder="Ej. Entrantes" required>
                                {!! $errors->first('name', '<span class="error invalid-feedback">:message</span>') !!}
                            </div>
                            <div class="form-group mb-0">
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" name="section_enabled" id="section-add-enabled-switch" value="1" checked>
                                    <label class="form-check-label" for="section-add-enabled-switch">Visible en la carta</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Crear sección</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
            <!-- Modify modal - Seccion -->
            <div class="modal fade" id="modal-modify-section">
                <div class="modal-dialog">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Modificar sección</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form role="form" method="POST" action="{{ route('admin.sections.update') }}">
                        {{ csrf_field() }} {{ method_field('PUT') }}
                        <div class="modal-body">
                            <div class="mb-3">
                                <label>Nombre Sección</label>
                                <input type="text" name="name" id="modify-name" autofocus value="{{ old('name') }}" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" placeholder="Nombre sección" required>
                                {!! $errors->first('name', '<span class="error invalid-feedback">:message</span>') !!}
                                <input type="hidden" value="" name="sectionid" id="modify-id">
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" name="section_enabled" id="section-modify-enabled-switch" value="1" checked="checked">
                                    <label class="form-check-label" for="section-modify-enabled-switch">Habilitado</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Guardar</button>
                        </div>
                    </form>
                    </div>
                    <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
            </div>
            <!-- /.modal -->
            <!-- Delete modal - Seccion -->
            <div class="modal fade" id="modal-delete-section">
                <div class="modal-dialog">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Eliminar sección</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form role="form" method="POST" action="{{ route('admin.sections.delete') }}">
                        {{ csrf_field() }} {{ method_field('DELETE') }}
                        <div class="modal-body">
                            <div class="mb-3">
                                <p>¿Estás seguro de eliminar la sección?</p>
                                <input type="hidden" value="" name="sectionid" id="delete-id">
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-outline-danger">Eliminar</button>
                        </div>
                    </form>
                    </div>
                    <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
            </div>
            <!-- /.modal -->
            @include('admin.sections.partials.product-modal', ['mode' => 'add', 'allergens' => $allergens])
            @include('admin.sections.partials.product-modal', ['mode' => 'modify', 'allergens' => $allergens])
            <!-- Delete modal - Producto -->
            <div class="modal fade" id="modal-delete-product">
                <div class="modal-dialog">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Eliminar producto</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form role="form" method="POST" action="{{ route('admin.products.delete') }}">
                        {{ csrf_field() }} {{ method_field('DELETE') }}
                        <div class="modal-body">
                            <div class="mb-3">
                                <p>¿Estás seguro de eliminar el producto?</p>
                                <input type="hidden" value="" name="productid" id="product-delete-id">
                                <input type="hidden" value="" name="product_delete_section_id" id="product-delete-section-id">
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-outline-danger">Eliminar</button>
                        </div>
                    </form>
                    </div>
                    <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
            </div>
            <!-- /.modal -->
</div>
@stop

@push('styles')
    <!-- Select2 -->
    <!-- Jquery UI -->
    <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
     <!-- Toastr -->
    <link rel="stylesheet" href="{{asset('adminlte/plugins/toastr/toastr.min.css')}}">

    @if((int) $company->menu_type === 1 && isset($fonts))
        <link rel="stylesheet" href="{{ asset('materio/css/webnu-company-studio.css') }}">
        @php
            $studioFontFamilies = [];
            foreach ($fonts as $fontMeta) {
                $family = str_replace(' ', '+', $fontMeta['family'] ?? 'Inter');
                $weights = $fontMeta['weights'] ?? '400;600;700';
                $studioFontFamilies[] = 'family=' . $family . ':wght@' . $weights;
            }
        @endphp
        @if(count($studioFontFamilies))
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?{{ implode('&', $studioFontFamilies) }}&display=swap" rel="stylesheet">
        @endif
    @endif
@endpush


@push('scripts')
<!-- Select2 -->
<!-- Jquery UI sortable -->
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<!-- Toastr -->
<script src="{{asset('adminlte/plugins/toastr/toastr.min.js')}}"></script>
<script>
    window.WebnuProductMedia = {
        baseUrl: '{{ URL::to('/') }}',
        maxVideoSeconds: {{ config('product_media.max_video_seconds', 30) }}
    };
</script>
<script>
    window.WebnuVideoShrink = { maxSeconds: {{ (int) config('product_media.max_video_seconds', 20) }}, maxKb: {{ (int) config('product_media.max_video_kb', 15360) }} };
</script>
<script src="{{ asset('js/webnu-video-shrink.js') }}?v={{ @filemtime(public_path('js/webnu-video-shrink.js')) }}"></script>
<script src="{{ asset('adminlte/js/product-media.js') }}"></script>
<script src="{{ asset('materio/js/webnu-daily-highlights.js') }}"></script>

<script>
    // $(function () {
    //     $('#sections-table').DataTable({
    //     "paging": true,
    //     "lengthChange": false,
    //     "searching": false,
    //     "ordering": true,
    //     "info": true,
    //     "autoWidth": false,
    //     "responsive": false,
    //     });
    // });
</script>

<script>
// Vista previa PDF (archivo seleccionado antes de guardar)
(function () {
    var pdfObjectUrl = null;
    var $preview = $('#pdf-menu-preview');
    var $filename = $('#pdf-preview-filename');
    var savedPdfUrl = $('#pdf-menu').data('pdf-url') || '';

    function revokePdfObjectUrl() {
        if (pdfObjectUrl) {
            URL.revokeObjectURL(pdfObjectUrl);
            pdfObjectUrl = null;
        }
    }

    function showPdfInPreview(url) {
        var $frame = $('#pdf-preview-frame');
        if (!$frame.length) {
            $preview.empty().append(
                $('<iframe>', {
                    id: 'pdf-preview-frame',
                    title: 'Vista previa del PDF de la carta',
                    src: url + '#toolbar=1&navpanes=0'
                })
            );
        } else {
            $frame.attr('src', url + '#toolbar=1&navpanes=0');
        }
        $('#pdf-preview-empty').remove();
    }

    function showEmptyPreview(message) {
        revokePdfObjectUrl();
        $('#pdf-preview-frame').remove();
        if (!$('#pdf-preview-empty').length) {
            $preview.html(
                '<div class="webnu-pdf-preview__empty" id="pdf-preview-empty">' +
                '<i class="fas fa-file-pdf"></i><p></p></div>'
            );
        }
        $('#pdf-preview-empty p').text(message || 'Aún no hay PDF. Sube uno para ver la vista previa aquí.');
        $filename.hide();
    }

    $('#pdf-menu-file').on('change', function () {
        var file = this.files && this.files[0];
        revokePdfObjectUrl();
        if (!file) {
            if (savedPdfUrl) {
                showPdfInPreview(savedPdfUrl);
                $filename.show();
            } else {
                showEmptyPreview();
            }
            return;
        }
        if (file.type !== 'application/pdf') {
            showEmptyPreview('Selecciona un archivo PDF válido.');
            return;
        }
        pdfObjectUrl = URL.createObjectURL(file);
        showPdfInPreview(pdfObjectUrl);
        $filename.html('<i class="fas fa-file-pdf text-primary"></i> Vista previa: <strong>' + file.name + '</strong> (guarda para publicar)').show();
    });
})();

function setMenuTypePanels(isCustom) {
    // Con la nueva UI por pestañas mantenemos siempre visible el panel de platos.
    // Solo alternamos la visibilidad del bloque PDF (sub-bloque dentro de Personalización).
    if (isCustom) {
        $('#pdf-menu').hide();
    } else {
        $('#pdf-menu').show();
    }
}

$(document).ready(function () {
    setMenuTypePanels($('#menu-type-custom').is(':checked'));
});

$('input[type=radio][name=menu_type]').on('change', function () {
    var isCustom = this.value === 'menu_type_custom';
    $('.webnu-menu-type__option').removeClass('is-active');
    $(this).closest('.webnu-menu-type__option').addClass('is-active');
    setMenuTypePanels(isCustom);
    update_menu_type(this.value);
});
// Actualizar el tipo de menu seleccionado
function update_menu_type(menuType){
    let baseurl = '{{URL::to('/')}}';
    let token = '{{ csrf_token() }}';
    let companyId = '{{ $company->id }}';

    $.ajax({
        url: baseurl+'/admin/sections/update_menu_type',
        type: 'POST',
        dataType: "JSON",
        data: {
                "company_id": companyId,
                "menu_type": menuType,
                "_method": 'PUT',
                "_token": token,
            },
        cache: false,
        success: function(result) {
            toastr.success('Tipo de carta cambiado correctamente.')
        },
        error: function(request,msg,error) { // What to do if we fail
            toastr.error('Se produjo un error al intentar cambiar el tipo de carta.')
        }
    });

    return false;
}


$(document).on('click', '.delete-section-btn', function(e){
    e.preventDefault();
    let deleteId = $(this).attr('data-id');
    $('#delete-id').val(deleteId);
});
$(document).on('click', '.modify-section-btn', function(e){
    e.preventDefault();
    let modifyId = $(this).attr('data-id');
    $('#modify-id').val(modifyId);
    let modifyName = $(this).attr('data-name');
    $('#modify-name').val(modifyName);
    let modifyEnabled = $(this).attr('data-enabled');
    if(modifyEnabled == "1"){
        $('#section-modify-enabled-switch').attr("checked", "checked");
    }
    else{
        $('#section-modify-enabled-switch').removeAttr("checked");
    }
});

//Productos
$(document).on('click', '.product-add-btn', function(){
    let sectionId = $(this).attr('section-id');
    $('#product-add-section-id').val(sectionId);
});
$(document).on('click','.product-modify',function(){
    let dataId = $(this).attr('data-id');
    let dataName = $(this).attr('data-name');
    let dataDescription = $(this).attr('data-description');
    let dataImage = $(this).attr('data-image');
    let dataVideo = $(this).attr('data-video');
    let dataPriceUnit = $(this).attr('data-price-unit');
    let dataPricePortion = $(this).attr('data-price-portion');
    let dataIndividualSale = $(this).attr('data-individual-sale');
    let dataWeightSale = $(this).attr('data-weight-sale');
    let dataEnabled = $(this).attr('data-enabled');
    let sectionId = $(this).attr('data-section-id');
    let dataAllergens = $(this).attr('data-allergens');
    /*console.log('ID: '+dataId);
    console.log('Name: '+dataName);
    console.log('Description: '+dataDescription);
    console.log('Image: '+dataImage);
    console.log('Price unit: '+dataPriceUnit);
    console.log('Price portion: '+dataPricePortion);
    console.log('Individual Sale: '+dataIndividualSale);
    console.log('Enabled: '+dataEnabled);
    console.log('Section ID: '+sectionId);
    console.log(dataAllergens);*/
    $('#product-modify-id').val(dataId);
    $('#product-add-section-id').val(sectionId);
    $('#product-modify-name').val(dataName);
    $('#product-modify-description').val(dataDescription);
    $('#product-modify-price-unit').val(dataPriceUnit);
    $('#product-modify-price-portion').val(dataPricePortion);
    $('#product-modify-section-id').val(sectionId);
    $('#delete-image-product-id').attr('product-id', dataId);
    $('#delete-video-product-id').attr('product-id', dataId);

    if (window.WebnuProductMediaUI) {
        window.WebnuProductMediaUI.loadModifyImage(dataImage || '');
        window.WebnuProductMediaUI.loadModifyVideo(dataVideo || '');
    }

    $('#product-modify-enabled').prop('checked', dataEnabled == 1 || dataEnabled == '1');

    var hasPortion = dataPricePortion != '' && dataPricePortion != null;
    $('#product-modify-enable-price-portion-switch').prop('checked', hasPortion);
    $('#product-modify-portion-price-group').toggleClass('hidden', !hasPortion);

    $('#product-modify-individual-sale').prop('checked', dataIndividualSale == 1 || dataIndividualSale == '1');
    $('#product-modify-weight-sale').prop('checked', dataWeightSale == 1 || dataWeightSale == '1');
    $('#product-modify-weight-unit-label').val($(this).attr('data-weight-unit-label') || '');
    if (window.syncWeightLabelWrap && document.getElementById('product-modify-weight-sale')) {
        window.syncWeightLabelWrap(document.getElementById('product-modify-weight-sale'));
    }

    var allergenIds = [];
    try {
        var parsed = JSON.parse(dataAllergens || '[]');
        if (Array.isArray(parsed)) {
            allergenIds = parsed.map(function (item) {
                return typeof item === 'object' && item !== null ? item.id : item;
            });
        }
    } catch (e) {
        allergenIds = [];
    }

    var $picker = $('#product-modify-allergens-picker');
    $picker.find('.webnu-allergen-chip__input').prop('checked', false);
    allergenIds.forEach(function (id) {
        $picker.find('.webnu-allergen-chip__input[value="' + id + '"]').prop('checked', true);
    });
});
// Eliminar imagen de producto
$(document).on('click','.product-image-delete',function(){
    let baseurl = '{{URL::to('/')}}';
    let productId = $(this).attr('product-id');
    let token = $(this).attr('data-token');

    $.ajax({
        url: baseurl+'/admin/products/delete_image_product/'+productId,
        type: 'DELETE',
        dataType: "JSON",
        data: {
                "product_id": productId,
                "_method": 'DELETE',
                "_token": token,
            },
        cache: false,
        success: function(result) {
            if (window.WebnuProductMediaUI) {
                window.WebnuProductMediaUI.loadModifyImage('');
            }
        },
        error: function(request,msg,error) { // What to do if we fail
            alert('Se produjo un error al intentar eliminar la imagen del producto.');
        }
    });

    return false;
});
$(document).on('click','.product-video-delete',function(){
    let baseurl = '{{URL::to('/')}}';
    let productId = $(this).attr('product-id');
    let token = $(this).attr('data-token');

    $.ajax({
        url: baseurl+'/admin/products/delete_video_product/'+productId,
        type: 'DELETE',
        dataType: "JSON",
        data: {
                "_token": token,
            },
        cache: false,
        success: function(result) {
            if (window.WebnuProductMediaUI) {
                window.WebnuProductMediaUI.loadModifyVideo('');
            }
        },
        error: function() {
            alert('Se produjo un error al intentar eliminar el vídeo del producto.');
        }
    });

    return false;
});
$(document).on('click','.product-delete',function(){
    let deleteId = $(this).attr('data-id');
    let sectionId = $(this).attr('section-id');
    $('#product-delete-id').val(deleteId);
    $('#product-delete-section-id').val(sectionId);
});

//Abrimos acordeon en caso de leer en la URL un anchor (para dejar en el mismo sitio tras refrescar)
$( document ).ready(function() {
    //let sectionCollapseId = $(this).attr('collapse-section-id');
    var full_url = window.location.href;
    var parts = full_url.split("#");
    if (parts.length > 1 && /^[A-Za-z0-9_-]+$/.test(parts[1])) {
        // Tras guardar, volver a la sección del ancla (#section-ID).
        var sectionId = parts[1].replace(/^section-/, '');
        var $target = $(document.getElementById(sectionId));
        if ($target.length) {
            $('html,body').animate({scrollTop: Math.max(0, $target.offset().top - 80)}, 'slow');
        }
    }
});
function togglePortionPriceGroup(prefix, checked) {
    $('#' + prefix + '-portion-price-group').toggleClass('hidden', !checked);
}
$("#product-add-enable-price-portion-switch").on('change', function() {
    togglePortionPriceGroup('product-add', $(this).is(':checked'));
});
$("#product-modify-enable-price-portion-switch").on('change', function() {
    togglePortionPriceGroup('product-modify', $(this).is(':checked'));
});

$('#modal-add-product').on('hidden.bs.modal', function () {
    $('#product-add-allergens-picker .webnu-allergen-chip__input').prop('checked', false);
});

//Cambiamos "," por "." al introducir los precios
/*$('#product-add-price-portion').keyup(function(e) {
    if(!isNumberKey(e)){
        $('#product-add-price-portion').val($('#product-add-price-portion').val().slice(0,-1));
    }
});
$('#product-modify-price-portion').keyup(function(e) {
    if(!isNumberKey(e)){
        $('#product-modify-price-portion').val($('#product-modify-price-portion').val().slice(0,-1));
    }
});
$('#product-modify-price-unit').keyup(function(e) {
    if(!isNumberKey(e)){
        $('#product-modify-price-unit').val($('#product-modify-price-unit').val().slice(0,-1));
    }
});
$('#product-add-price-unit').keyup(function(e) {
    if(!isNumberKey(e)){
        $('#product-add-price-unit').val($('#product-add-price-unit').val().slice(0,-1));
    }
});


function isNumberKey(evt) {
    //190 es el código del punto del teclado de texto
    //110 es el código del punto del teclado numérico
    var charCode = (evt.which) ? evt.which : event.keyCode;
    if (charCode != 46 && charCode != 110 && charCode != 190 && charCode > 31
    && (charCode < 48 || charCode > 57))
        return false;

    return true;
}*/

//Ordenar secciones con jquery ui sortable
$(function(){
    //$('.sortable-section').sortable();
    $('#sortable-section').sortable({
        axis: 'y',
        handle: '.webnu-section-drag-handle',
        update: function (event, ui) {
            var newSectionOrder = $(this).sortable('toArray').toString();
            let token = $(this).attr('data-token');
            let baseurl = '{{URL::to('/')}}';
            console.log('NEW SECTION ORDER: '+newSectionOrder);

            $.ajax({
                url: baseurl+'/admin/products/order_section',
                method: 'POST',
                dataType: "JSON",
                data: {
                        "new_section_order": newSectionOrder,
                        "_method": 'PUT',
                        "_token": token,
                    },
                cache: false,
                success: function(result) {
                    toastr.success('Secciones ordenadas correctamente.')
                },
                error: function(request,msg,error) { // What to do if we fail
                    toastr.error('Se produjo un error al intentar ordenar la sección.')
                    return false;
                }
            });

            return true;
        }
    });
    $( "#sortable-section" ).disableSelection();
});

//Ordenar productos con jquery ui sortable
$(function(){
    $('.sortable-product').sortable({
        axis: 'y',
        handle: '.webnu-drag-handle',
        update: function (event, ui) {
            var sectionId = $(this).attr('section-id');
            var newProductOrder = $(this).sortable('toArray').toString();
            let token = $(this).attr('data-token');
            let baseurl = '{{URL::to('/')}}';

            $.ajax({
                url: baseurl+'/admin/products/order_product',
                method: 'POST',
                dataType: "JSON",
                data: {
                        "section_id": sectionId,
                        "new_product_order": newProductOrder,
                        "_method": 'PUT',
                        "_token": token,
                    },
                cache: false,
                success: function(result) {
                    toastr.success('Productos ordenados correctamente.')
                },
                error: function(request,msg,error) { // What to do if we fail
                    toastr.error('Se produjo un error al intentar ordenar la sección.')
                    return false;
                }
            });

            return true;
        }
    });
});

// ---- Subida inline de foto/vídeo desde la card del plato ----
(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-add-media]');
        if (!btn) return;
        var media = btn.closest('[data-product-media]');
        if (!media) return;

        if (btn.getAttribute('data-locked') === '1') {
            if (typeof toastr !== 'undefined') {
                toastr.warning('Los vídeos están disponibles en planes de pago.');
            }
            return;
        }

        var type = btn.getAttribute('data-add-media');
        var sel = type === 'video' ? '[data-product-video-input]' : '[data-product-image-input]';
        var input = media.querySelector(sel);
        if (input) input.click();
    });

    function uploadFile(media, file, type) {
        var url = media.getAttribute(type === 'video' ? 'data-upload-video-url' : 'data-upload-image-url');
        var token = media.getAttribute('data-token');
        if (!url || !token) return;

        var loading = media.querySelector('[data-media-loading]');
        if (loading) loading.hidden = false;

        var fd = new FormData();
        fd.append(type === 'video' ? 'video' : 'image', file);
        fd.append('_token', token);

        fetch(url, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(function (r) {
            return r.json().then(function (j) { return { ok: r.ok, json: j }; });
        })
        .then(function (res) {
            if (loading) loading.hidden = true;
            if (res.ok && res.json && res.json.success) {
                if (typeof toastr !== 'undefined') {
                    toastr.success(type === 'video' ? 'Vídeo subido correctamente.' : 'Foto subida correctamente.');
                }
                if (type === 'video') {
                    window.location.reload();
                    return;
                }
                var img = document.createElement('img');
                img.className = 'webnu-dish-card__img';
                img.setAttribute('data-product-image', '');
                img.src = res.json.image_url || '';
                img.alt = '';
                var placeholder = media.querySelector('[data-product-placeholder]');
                if (placeholder) placeholder.replaceWith(img);
                var inImage = media.querySelector('[data-product-image-input]');
                if (inImage) inImage.remove();
                var inVideo = media.querySelector('[data-product-video-input]');
                if (inVideo) inVideo.remove();
            } else {
                var msg = (res.json && (res.json.message || (res.json.errors && Object.values(res.json.errors)[0][0])))
                    || 'No se pudo subir el archivo.';
                if (typeof toastr !== 'undefined') toastr.error(msg);
            }
        })
        .catch(function () {
            if (loading) loading.hidden = true;
            if (typeof toastr !== 'undefined') toastr.error('Error de red al subir el archivo.');
        });
    }

    document.addEventListener('change', function (e) {
        var input = e.target.closest('[data-product-image-input], [data-product-video-input]');
        if (!input || !input.files || !input.files[0]) return;
        var media = input.closest('[data-product-media]');
        if (!media) return;
        var type = input.hasAttribute('data-product-video-input') ? 'video' : 'image';
        uploadFile(media, input.files[0], type);
    });
})();

</script>

@if((int) $company->menu_type === 1 && isset($templateLabels, $themePresets, $previewUrl))
    <script>
        window.WebnuCompanyStudio = window.WebnuCompanyStudio || {
            companyId: {{ $company->id }},
            csrf: '{{ csrf_token() }}',
            previewUrl: @json($previewUrl),
            activeStep: 'design',
            themePresets: @json($themePresets),
            surfaceModes: @json(config('company_templates.surface_modes', [])),
            templateLabels: @json($templateLabels),
            steps: ['design'],
            logoUrl: @json($company->logo ? '/img/' . $company->logo : null),
            headerUrl: @json($company->background_header ? '/img/' . $company->background_header : null),
        };
    </script>
    <script src="{{ asset('materio/js/webnu-company-studio.js') }}"></script>
@endif

@endpush

