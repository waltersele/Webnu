<?php

namespace App\Filament\Resources\BlogPostResource\Pages;

use App\Filament\Resources\BlogPostResource;
use App\Services\PlatformBlogService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBlogPost extends CreateRecord
{
    protected static string $resource = BlogPostResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $data['featured_image'] = BlogPostResource::uploadedFile($data['featured_image'] ?? null);
        BlogPostResource::validatePayload($data);

        return app(PlatformBlogService::class)->create($data, (int) auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return BlogPostResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
