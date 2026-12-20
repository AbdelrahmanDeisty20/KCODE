<?php

namespace App\Filament\Resources\SkincareGuideSettingResource\Pages;

use App\Filament\Resources\SkincareGuideSettingResource;
use App\Support\StaticCache;
use Filament\Resources\Pages\CreateRecord;

class CreateSkincareGuideSetting extends CreateRecord
{
    protected static string $resource = SkincareGuideSettingResource::class;

    protected function afterCreate(): void
    {
        StaticCache::forget('skincare_guide', 'sitemap');
    }
}
