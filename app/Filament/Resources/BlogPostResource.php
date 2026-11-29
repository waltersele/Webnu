<?php

namespace App\Filament\Resources;

use App\BlogCategory;
use App\BlogPost;
use App\Filament\Resources\BlogPostResource\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\EditBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\ListBlogPosts;
use App\Http\Requests\Admin\PlatformBlogPostRequest;
use App\Rules\FaqSchemaRules;
use App\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Artículos del blog de Webnu (modelo propio, antes /admin/platform/blog). Guarda con
 * PlatformBlogService, igual que el panel antiguo. Pasar al módulo blog del núcleo exige
 * migrar los artículos (saas:blog:import) y va en su propio PR.
 */
class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|\UnitEnum|null $navigationGroup = 'Blog';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'blog';

    protected static ?string $modelLabel = 'artículo';

    protected static ?string $pluralModelLabel = 'Artículos';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    /** @return array<string, string> */
    public static function locales(): array
    {
        return collect(config('blog.locales', []))->map(fn ($m, $k) => $m['label'] ?? $k)->all();
    }

    public static function statuses(): array
    {
        return [
            BlogPost::STATUS_DRAFT => 'Borrador',
            BlogPost::STATUS_PUBLISHED => 'Publicado',
            BlogPost::STATUS_SCHEDULED => 'Programado',
        ];
    }

    public static function form(Schema $schema): Schema
    {
        $tabs = [];
        foreach (static::locales() as $code => $label) {
            $tabs[] = Tab::make($label)->schema([
                TextInput::make("translations.$code.title")->label('Título')->maxLength(255),
                TextInput::make("translations.$code.slug")->label('Slug')->maxLength(120)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->helperText('Vacío: se genera del título.'),
                Textarea::make("translations.$code.excerpt")->label('Entradilla')->rows(2)->maxLength(1000),
                Textarea::make("translations.$code.body")->label('Cuerpo (Markdown/HTML)')->rows(16),
                TextInput::make("translations.$code.meta_title")->label('Meta title')->maxLength(255),
                Textarea::make("translations.$code.meta_description")->label('Meta description')->rows(2)->maxLength(500),
                TextInput::make("translations.$code.focus_keyword")->label('Keyword principal')->maxLength(191),
                Textarea::make("translations.$code.faq_schema")->label('FAQ (JSON)')->rows(4)
                    ->helperText('Opcional. JSON de preguntas y respuestas para schema.org.'),
            ]);
        }

        return $schema->components([
            Section::make('Publicación')->columns(3)->schema([
                Select::make('status')->label('Estado')->options(static::statuses())->required()->default(BlogPost::STATUS_DRAFT),
                DateTimePicker::make('published_at')->label('Fecha de publicación'),
                Select::make('blog_category_id')->label('Categoría')
                    ->options(fn () => BlogCategory::orderBy('name')->pluck('name', 'id')->all())->placeholder('Sin categoría'),
            ]),
            Section::make('Imagen destacada')->columns(2)->collapsible()->schema([
                FileUpload::make('featured_image')->label('Nueva imagen')
                    ->image()->maxSize(5120)->storeFiles(false)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']),
                TextInput::make('featured_image_alt')->label('Texto alternativo')->maxLength(255),
                Checkbox::make('remove_featured_image')->label('Quitar la imagen actual'),
            ]),
            Tabs::make('Idiomas')->tabs($tabs)->columnSpanFull(),
        ]);
    }

    /** FileUpload con storeFiles(false) entrega el archivo (o un array con él): el servicio espera un UploadedFile. */
    public static function uploadedFile(mixed $value): ?\Illuminate\Http\UploadedFile
    {
        if (is_array($value)) {
            $value = array_values($value)[0] ?? null;
        }

        return $value instanceof \Illuminate\Http\UploadedFile ? $value : null;
    }

    /**
     * Mismas reglas que PlatformBlogPostRequest (incluida la FAQ en JSON y que haya contenido).
     *
     * @throws ValidationException
     */
    public static function validatePayload(array $data): void
    {
        $rules = (new PlatformBlogPostRequest())->rules();
        unset($rules['featured_image']);
        $validator = validator(array_merge($data, ['featured_image' => null]), $rules);
        $validator->after(function ($v) use ($data) {
            $hasContent = false;
            foreach (array_keys(static::locales()) as $locale) {
                $t = $data['translations'][$locale] ?? [];
                if (trim((string) ($t['title'] ?? '')) !== '' || trim((string) ($t['body'] ?? '')) !== '') {
                    $hasContent = true;
                }
                $faq = $t['faq_schema'] ?? null;
                if ($faq === null || $faq === '') {
                    continue;
                }
                $decoded = json_decode(trim((string) $faq), true);
                if (json_last_error() !== JSON_ERROR_NONE || validator(['faq_schema' => $decoded], FaqSchemaRules::rules())->fails()) {
                    $v->errors()->add("data.translations.$locale.faq_schema", 'JSON de FAQ no válido.');
                }
            }
            if (! $hasContent) {
                $v->errors()->add('data.translations.es.title', 'Escribe al menos un título o un cuerpo en algún idioma.');
            }
        });
        $validator->validate();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'category']))
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Título')
                    ->state(fn (BlogPost $record): string => $record->translationFor('es')?->title
                        ?? $record->translations->first()?->title ?? '(sin título)'),
                TextColumn::make('locales')->label('Idiomas')
                    ->state(fn (BlogPost $record): string => $record->translations->pluck('locale')->implode(', ')),
                TextColumn::make('category.name')->label('Categoría')->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (string $state): string => static::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === BlogPost::STATUS_PUBLISHED ? 'success' : 'gray'),
                TextColumn::make('published_at')->label('Publicación')->dateTime('d/m/Y H:i')->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(static::statuses()),
                SelectFilter::make('blog_category_id')->label('Categoría')
                    ->options(fn () => BlogCategory::orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('publish')->label('Publicar')->icon('heroicon-o-globe-alt')
                    ->visible(fn (BlogPost $record) => $record->status !== BlogPost::STATUS_PUBLISHED)
                    ->requiresConfirmation()
                    ->action(function (BlogPost $record): void {
                        $record->status = BlogPost::STATUS_PUBLISHED;
                        $record->published_at = $record->published_at ?? now();
                        $record->save();
                    }),
                Action::make('draft')->label('A borrador')->icon('heroicon-o-pencil')->color('gray')
                    ->visible(fn (BlogPost $record) => $record->status === BlogPost::STATUS_PUBLISHED)
                    ->requiresConfirmation()
                    ->action(function (BlogPost $record): void {
                        $record->status = BlogPost::STATUS_DRAFT;
                        $record->save();
                    }),
                Action::make('preview')->label('Vista previa')->icon('heroicon-o-eye')->color('gray')
                    ->url(fn (BlogPost $record): ?string => ($t = $record->translations->first())
                        ? route('admin.platform.blog.preview', [$record, $t->locale]) : null, shouldOpenInNewTab: true),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlogPosts::route('/'),
            'create' => CreateBlogPost::route('/create'),
            'edit' => EditBlogPost::route('/{record}/edit'),
        ];
    }
}
