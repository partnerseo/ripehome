<?php

namespace App\Filament\Resources\InstagramRuleResource\Pages;

use App\Filament\Resources\InstagramRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInstagramRules extends ListRecords
{
    protected static string $resource = InstagramRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Yeni otomasyon')];
    }

}
