<?php

namespace App\Filament\Resources\BlogPostResource\Pages;

use App\BlogPost;
use App\Filament\Resources\BlogPostResource;
use App\Services\PlatformBlogService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditBlogPost extends EditRecord
{
    protected static string $resource = BlogPostResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var BlogPost $post */
        $post = $this->getRecord()->load('translations');
        $data['translations'] = [];
        foreach ($post->translations as $t) {
            $data['translations'][$t->locale] = [
                'title' => $t->title, 'slug' => $t->slug, 'excerpt' => $t->excerpt, 'body' => $t->body,
                'meta_title' => $t->meta_title, 'meta_description' => $t->meta_description,
                'focus_keyword' => $t->focus_keyword,
                'faq_schema' => $t->faq_schema ? json_encode($t->faq_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : null,
            ];
        }
        $data['featured_image'] = null;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $data['featured_image'] = BlogPostResource::uploadedFile($data['featured_image'] ?? null);
        BlogPostResource::validatePayload($data);

        /** @var BlogPost $record */
        return app(PlatformBlogService::class)->update($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Vista previa')->icon('heroicon-o-eye')->color('gray')
                ->url(fn (): ?string => ($t = $this->getRecord()->translations->first())
                    ? route('admin.platform.blog.preview', [$this->getRecord(), $t->locale]) : null, shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }
}
