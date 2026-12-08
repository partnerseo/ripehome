<?php

namespace App\Filament\Resources\InstagramRuleResource\Pages;

use App\Filament\Resources\InstagramRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInstagramRule extends EditRecord
{
    protected static string $resource = InstagramRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
