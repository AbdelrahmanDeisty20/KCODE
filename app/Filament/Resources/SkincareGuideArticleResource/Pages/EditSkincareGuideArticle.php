<?php

namespace App\Filament\Resources\SkincareGuideArticleResource\Pages;

use App\Filament\Resources\SkincareGuideArticleResource;
use App\Support\StaticCache;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSkincareGuideArticle extends EditRecord
{
    protected static string $resource = SkincareGuideArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

            Actions\DeleteAction::make()
                ->after(fn () => StaticCache::forget('skincare_guide', 'sitemap')),
        ];
    }

    protected function afterSave(): void
    {
        StaticCache::forget('skincare_guide', 'sitemap');
    }
}
