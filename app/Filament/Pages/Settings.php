<?php

namespace App\Filament\Pages;

use App\PlatformSetting;
use App\Services\Platform\PlatformSettingsFormHandler;
use App\User;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

/**
 * Marca de Webnu: logotipo, isotipo, favicon e imagen para redes.
 *
 * Las claves y configuraciones (correo, contacto, Stripe, Gemini, Google, TVPik,
 * cartelería, medición, Resend…) se editan en Ajustes del núcleo (/panel/ajustes).
 * Esta página queda solo para subir archivos de marca hasta que el núcleo lo permita
 * desde Ajustes; las rutas se guardan también en el almacén del núcleo.
 */
class Settings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static string|\UnitEnum|null $navigationGroup = 'Webnu';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Marca';

    protected static ?string $title = 'Marca de Webnu';

    protected static ?string $slug = 'marca';

    protected string $view = 'filament.pages.settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $this->form->fill([]);
    }

    public function form(Schema $schema): Schema
    {
        $brand = [];
        foreach (PlatformSettingsFormHandler::brandAssetKeys() as $key => $meta) {
            $brand[] = FileUpload::make("brand_upload.$key")->label($meta['label'])
                ->helperText($meta['recommended_size'] . (PlatformSetting::getValue('brand_' . $key . '_path') ? ' · Personalizado.' : ' · Por defecto.'))
                ->storeFiles(false)->maxSize(1024)
                ->acceptedFileTypes(explode(',', $meta['accept']));
            $brand[] = Checkbox::make("brand_reset.$key")->label('Restablecer «' . $meta['label'] . '» al valor por defecto');
        }

        return $schema->statePath('data')->columns(2)->components($brand);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $handler = app(PlatformSettingsFormHandler::class);

        foreach (PlatformSettingsFormHandler::brandAssetKeys() as $key => $meta) {
            if (! empty($state['brand_reset'][$key])) {
                $handler->deleteBrandAsset($key);

                continue;
            }
            $file = $state['brand_upload'][$key] ?? null;
            if (is_array($file)) {
                $file = array_values($file)[0] ?? null;
            }
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $handler->storeBrandAsset($key, $file);
            }
        }

        Notification::make()->title('Marca guardada.')->success()->send();
        $this->mount();
    }
}
