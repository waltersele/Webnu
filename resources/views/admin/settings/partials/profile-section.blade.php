<div class="card wn-settings-card" id="perfil">
    <div class="card-body p-4">
        <h2 class="wn-settings-section-title">Perfil</h2>
        <p class="wn-settings-section-lead">Actualiza tus datos de contacto y revisa la información de acceso.</p>

        <form method="POST" action="{{ route('admin.settings.profile') }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="settings-name">Nombre</label>
                    <input type="text" class="form-control" id="settings-name" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="settings-phone">Teléfono</label>
                    <input type="text" class="form-control" id="settings-phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+34 600 000 000">
                </div>
                <div class="col-12">
                    <label class="form-label" for="settings-email">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="ti ti-lock"></i></span>
                        <input type="email" class="form-control" id="settings-email" value="{{ $user->email }}" readonly disabled>
                    </div>
                    <div class="form-text">El email no se puede cambiar desde aquí.</div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="btn btn-outline-secondary">Cambiar contraseña</a>
                @endif
                <a href="{{ route('admin.companies.index') }}" class="btn btn-outline-secondary">Gestionar negocios</a>
            </div>
        </form>
    </div>
</div>

@if (\App\Services\Marketing\MarketingConsent::enabled())
<div class="card wn-settings-card mt-4" id="comunicaciones">
    <div class="card-body p-4">
        <h2 class="wn-settings-section-title">Comunicaciones</h2>
        <p class="wn-settings-section-lead">
            Los avisos de tu cuenta y de facturación te llegan siempre. Aquí decides si quieres además consejos y novedades.
        </p>
        <form method="POST" action="{{ route('admin.settings.marketing') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="marketing" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="marketing" value="1" id="marketing-opt-in"
                       @checked(\App\Services\Marketing\MarketingConsent::allows($user))>
                <label class="form-check-label" for="marketing-opt-in">Quiero recibir consejos para sacar partido a mi carta y novedades de Webnu</label>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Guardar</button>
        </form>
    </div>
</div>

@endif
@if (session()->has('impersonator_id'))
{{-- Entrando como el usuario desde /panel: no se puede borrar su cuenta desde aquí. --}}
<div class="alert alert-secondary mt-4 mb-0" id="eliminar-cuenta">
    Estás viendo la cuenta como administrador. La eliminación de la cuenta solo la puede hacer el propio usuario.
</div>
@else
<div class="card wn-settings-card border-danger mt-4" id="eliminar-cuenta">
    <div class="card-body p-4">
        <h2 class="wn-settings-section-title text-danger">Zona peligrosa</h2>
        <p class="wn-settings-section-lead">
            Eliminar tu cuenta borra de forma permanente tus cartas, menús y datos asociados. Esta acción no se puede deshacer.
        </p>

        <form method="POST" action="{{ route('admin.settings.account') }}"
              onsubmit="return confirm('¿Seguro que quieres eliminar tu cuenta de forma permanente?');">
            @csrf
            @method('DELETE')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="confirm-email">Confirma tu email</label>
                    {{-- type="text" para que el navegador no lo autorrellene con el email guardado. --}}
                    <input type="text" inputmode="email" class="form-control @error('confirm_email') is-invalid @enderror"
                           id="confirm-email" name="confirm_email" value="{{ old('confirm_email') }}"
                           placeholder="{{ $user->email }}" required autocomplete="off"
                           autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>
                    @error('confirm_email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                @if ($user->password)
                    <div class="col-md-6">
                        <label class="form-label" for="delete-password">Contraseña actual</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="delete-password" name="password" required autocomplete="new-password"
                               data-lpignore="true" data-1p-ignore>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endif
            </div>

            <button type="submit" class="btn btn-danger mt-4">Eliminar mi cuenta</button>
        </form>
    </div>
</div>
@endif
