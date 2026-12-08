<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InstagramRuleResource\Pages;
use App\Models\InstagramRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InstagramRuleResource extends Resource
{
    protected static ?string $model = InstagramRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationLabel = 'Instagram Otomasyonları';

    protected static ?string $navigationGroup = 'Instagram';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Otomasyon';

    protected static ?string $pluralModelLabel = 'Instagram Otomasyonları';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Tetikleyici')
                ->description('Bir gönderiye bu kelimelerden biri yorum olarak yazılınca otomasyon çalışır.')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Otomasyon adı')
                        ->placeholder('Örn: Fiyat soranlara DM')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TagsInput::make('keywords')
                        ->label('Anahtar kelimeler')
                        ->placeholder('Kelime yazıp Enter\'a basın')
                        ->helperText('Örn: fiyat, price, bilgi, dm. Boş bırakılırsa TÜM yorumlarda çalışır. Büyük/küçük harf fark etmez.')
                        ->separator(',')
                        ->afterStateHydrated(function ($component, $state) {
                            $component->state(is_string($state) ? array_values(array_filter(array_map('trim', explode(',', $state)))) : ($state ?? []));
                        })
                        ->dehydrateStateUsing(fn ($state) => implode(',', (array) $state)),

                    Forms\Components\Select::make('match_type')
                        ->label('Eşleşme')
                        ->options([
                            'contains' => 'Yorum bu kelimeyi içeriyorsa',
                            'exact' => 'Yorum tam olarak bu kelimeyse',
                        ])
                        ->default('contains')
                        ->required(),

                    Forms\Components\TextInput::make('media_id')
                        ->label('Sadece bu gönderi (Medya ID)')
                        ->helperText('Boş bırakılırsa tüm gönderilerde çalışır. Medya ID\'yi "Instagram Yorumları" listesinde görebilirsiniz.')
                        ->maxLength(255),
                ])->columns(2),

            Forms\Components\Section::make('Yanıt')
                ->schema([
                    Forms\Components\Textarea::make('public_reply')
                        ->label('Yoruma herkese açık yanıt (isteğe bağlı)')
                        ->rows(3)
                        ->placeholder("{kullanici} DM'den detayları gönderdik 📩\n{kullanici} Mesaj kutunuzu kontrol edin 🙏")
                        ->helperText('Her satır ayrı bir varyant; rastgele biri seçilir (hep aynı metni yazmak spam sayılabilir). {kullanici} → @kullanıcıadı'),

                    Forms\Components\Textarea::make('dm_text')
                        ->label('Özel mesaj (DM) metni')
                        ->rows(4)
                        ->maxLength(900)
                        ->helperText('BOŞ bırakılırsa yapay zeka yoruma göre kişisel bir DM yazar ve uygun ürün linklerini ekler. Instagram yorum başına yalnızca 1 DM\'e izin verir (yorumdan sonraki 7 gün içinde).'),
                ]),

            Forms\Components\Section::make()
                ->schema([
                    Forms\Components\Toggle::make('is_active')->label('Aktif')->default(true),
                    Forms\Components\TextInput::make('order')->label('Öncelik (küçük olan önce)')->numeric()->default(0),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Ad')->searchable(),
                Tables\Columns\TextColumn::make('keywords')
                    ->label('Kelimeler')
                    ->formatStateUsing(fn ($state) => $state ?: 'Tüm yorumlar')
                    ->limit(50),
                Tables\Columns\TextColumn::make('dm_text')
                    ->label('DM')
                    ->formatStateUsing(fn ($state) => $state ? 'Sabit metin' : 'Yapay zeka')
                    ->default('Yapay zeka')
                    ->badge(),
                Tables\Columns\TextColumn::make('media_id')->label('Gönderi')->placeholder('Tümü'),
                Tables\Columns\TextColumn::make('trigger_count')->label('Tetiklenme')->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstagramRules::route('/'),
            'create' => Pages\CreateInstagramRule::route('/create'),
            'edit' => Pages\EditInstagramRule::route('/{record}/edit'),
        ];
    }
}
