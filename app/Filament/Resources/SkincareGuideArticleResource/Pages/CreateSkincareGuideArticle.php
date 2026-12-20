<?php

namespace App\Filament\Resources\SkincareGuideArticleResource\Pages;

use App\Filament\Resources\SkincareGuideArticleResource;
use App\Support\StaticCache;
use Filament\Resources\Pages\CreateRecord;

class CreateSkincareGuideArticle extends CreateRecord
{
    protected static string $resource = SkincareGuideArticleResource::class;

    protected function afterCreate(): void
    {
        StaticCache::forget('skincare_guide', 'sitemap');
    }
}
