<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ChatConversationResource\Pages;
use App\Models\ChatConversation;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ChatConversationResource extends Resource
{
    protected static ?string $model = ChatConversation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Sohbetler (Bot)';

    protected static ?string $navigationGroup = 'Mesajlar';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Sohbet';

    protected static ?string $pluralModelLabel = 'Sohbetler';

    public static function getNavigationBadge(): ?string
    {
        $count = ChatConversation::where('needs_human', true)->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('member');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_message_at', 'desc')
            ->poll('15s')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('first_message')
                    ->label('İlk mesaj')
                    ->state(fn (ChatConversation $r) => $r->messages()->where('role', 'user')->value('content'))
                    ->limit(60)
                    ->wrap(),

                Tables\Columns\TextColumn::make('channel')
                    ->label('Kanal')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'instagram' ? 'Instagram' : 'Web')
                    ->color(fn ($state) => $state === 'instagram' ? 'danger' : 'gray')
                    ->description(fn (ChatConversation $r) => $r->external_username ? '@' . $r->external_username : null),

                Tables\Columns\TextColumn::make('member.email')
                    ->label('Üye')
                    ->placeholder('Ziyaretçi')
                    ->searchable(),

                Tables\Columns\TextColumn::make('locale')
                    ->label('Dil')
                    ->badge()
                    ->state(fn (ChatConversation $r) => $r->channel === 'instagram' ? null : $r->locale)
                    ->formatStateUsing(fn ($state) => strtoupper($state))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('message_count')
                    ->label('Mesaj')
                    ->sortable(),

                Tables\Columns\IconColumn::make('needs_human')
                    ->label('Temsilci')
                    ->boolean()
                    ->trueIcon('heroicon-o-hand-raised')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('danger')
                    ->falseColor('gray')
                    ->sortable(),

                Tables\Columns\IconColumn::make('bot_paused')
                    ->label('Bot')
                    ->boolean()
                    ->trueIcon('heroicon-o-pause-circle')
                    ->falseIcon('heroicon-o-cpu-chip')
                    ->trueColor('warning')
                    ->falseColor('success'),

                Tables\Columns\IconColumn::make('is_read')
                    ->label('Okundu')
                    ->boolean(),

                Tables\Columns\TextColumn::make('last_message_at')
                    ->label('Son mesaj')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('channel')->label('Kanal')->options(['web' => 'Web', 'instagram' => 'Instagram']),
                Tables\Filters\TernaryFilter::make('needs_human')->label('Temsilci istenenler'),
                Tables\Filters\TernaryFilter::make('is_read')->label('Okunma durumu'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Aç'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatConversations::route('/'),
            'view'  => Pages\ViewChatConversation::route('/{record}'),
        ];
    }
}
