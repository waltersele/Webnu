<?php

namespace App\Filament\Resources;

use App\BlogCategory;
use App\Filament\Resources\BlogCategoryResource\Pages\ManageBlogCategories;
use App\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Categorías del blog de Webnu. Antes /admin/platform/blog/categories. */
class BlogCategoryResource extends Resource
{
    protected static ?string $model = BlogCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Blog';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'blog-categorias';

    protected static ?string $modelLabel = 'categoría';

    protected static ?string $pluralModelLabel = 'Categorías';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(120),
            TextInput::make('slug')->label('Slug (opcional)')->maxLength(120)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(ignoreRecord: true)
                ->helperText('En minúsculas y con guiones. Vacío: se genera del nombre.'),
        ]);
    }

    /** Mismo criterio de slug que el panel antiguo. */
    public static function normalize(array $data, ?int $ignoreId = null): array
    {
        $data['slug'] = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : BlogCategory::uniqueSlugFromName($data['name'], $ignoreId);

        return $data;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('posts'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug'),
                TextColumn::make('posts_count')->label('Artículos'),
            ])
            ->recordActions([
                EditAction::make()->mutateDataUsing(fn (array $data, BlogCategory $record) => static::normalize($data, $record->id)),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, BlogCategory $record) {
                        if ($record->posts()->exists()) {
                            Notification::make()->title('No se puede eliminar: hay artículos asignados.')->danger()->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBlogCategories::route('/')];
    }
}
