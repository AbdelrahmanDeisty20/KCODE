<?php

namespace App\Filament\Resources\SkincareGuideSettingResource\Pages;

use App\Filament\Resources\SkincareGuideSettingResource;
use App\Models\SkincareGuideSetting;
use App\Support\StaticCache;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSkincareGuideSettings extends ListRecords
{
    protected static string $resource = SkincareGuideSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('إنشاء إعدادات الدليل')
                ->visible(fn () => SkincareGuideSetting::count() === 0),

            Actions\Action::make('flush_cache')
                ->label(app()->getLocale() === 'en' ? 'Clear Guide Cache' : 'تفريغ كاش دليل العناية')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->action(function (): void {
                    StaticCache::forget('skincare_guide', 'sitemap');

                    Notification::make()
                        ->title(app()->getLocale() === 'en' ? 'Skincare Guide cache cleared' : 'تم تفريغ كاش دليل العناية بنجاح')
                        ->success()
                        ->send();
                }),
        ];
    }
}
