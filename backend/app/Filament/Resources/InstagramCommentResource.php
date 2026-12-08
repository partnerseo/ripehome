<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InstagramCommentResource\Pages;
use App\Models\InstagramComment;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InstagramCommentResource extends Resource
{
    protected static ?string $model = InstagramComment::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationLabel = 'Instagram Yorumları';

    protected static ?string $navigationGroup = 'Instagram';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Yorum';

    protected static ?string $pluralModelLabel = 'Instagram Yorumları';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('30s')
            ->columns([
                Tables\Columns\TextColumn::make('username')
                    ->label('Kullanıcı')
                    ->formatStateUsing(fn ($state) => $state ? '@' . $state : '—')
                    ->url(fn (InstagramComment $r) => $r->username ? 'https://instagram.com/' . $r->username : null, true)
                    ->searchable(),
                Tables\Columns\TextColumn::make('text')->label('Yorum')->limit(80)->wrap()->searchable(),
                Tables\Columns\TextColumn::make('rule.name')->label('Otomasyon')->placeholder('Eşleşmedi'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ['replied' => 'Yanıtlandı', 'failed' => 'Hata', 'ignored' => '—'][$state] ?? $state)
                    ->color(fn ($state) => ['replied' => 'success', 'failed' => 'danger'][$state] ?? 'gray')
                    ->tooltip(fn (InstagramComment $r) => $r->error),
                Tables\Columns\TextColumn::make('media_id')->label('Medya ID')->copyable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('Durum')->options([
                    'replied' => 'Yanıtlandı', 'failed' => 'Hata', 'ignored' => 'Eşleşmedi',
                ]),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstagramComments::route('/'),
        ];
    }
}
