<?php

namespace App\Filament\Resources\InstagramRuleResource\Pages;

use App\Filament\Resources\InstagramRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateInstagramRule extends CreateRecord
{
    protected static string $resource = InstagramRuleResource::class;


    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
