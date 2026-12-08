<?php

namespace App\Filament\Resources\ChatConversationResource\Pages;

use App\Filament\Resources\ChatConversationResource;
use App\Models\ChatConversation;
use App\Services\InstagramService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/**
 * Sohbet detayı: mesaj geçmişi, temsilci olarak yanıt yazma, botu durdurma.
 *
 * @property ChatConversation $record
 */
class ViewChatConversation extends ViewRecord
{
    protected static string $resource = ChatConversationResource::class;

    protected static string $view = 'filament.chat.view-conversation';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (!$this->record->is_read) {
            $this->record->update(['is_read' => true]);
        }
    }

    public function getTitle(): string
    {
        return 'Sohbet #' . $this->record->id;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('reply')
                ->label('Temsilci olarak yanıtla')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->form([
                    Forms\Components\Textarea::make('content')
                        ->label('Mesaj')
                        ->required()
                        ->rows(4)
                        ->maxLength(2000),
                    Forms\Components\Toggle::make('pause_bot')
                        ->label('Bu sohbette botu durdur (konuşmayı devral)')
                        ->default(true),
                ])
                ->action(function (array $data) {
                    $content = trim($data['content']);
                    $externalId = null;

                    // Instagram sohbetinde yanıt kullanıcının DM kutusuna gönderilir
                    if ($this->record->channel === 'instagram') {
                        $lastUser = $this->record->last_user_message_at;
                        if (!$lastUser || $lastUser->lt(now()->subDays(7))) {
                            Notification::make()->title('Gönderilemedi')->body('Instagram yalnızca müşterinin son mesajından sonraki 7 gün içinde yanıt verilmesine izin verir.')->danger()->send();
                            return;
                        }
                        try {
                            // 24 saati geçtiyse "insan temsilci" etiketiyle (7 güne kadar) gönder
                            $ids = app(InstagramService::class)->sendText(
                                $this->record->external_user_id,
                                $content,
                                humanAgent: $lastUser->lt(now()->subHours(24)),
                            );
                            $externalId = $ids[0] ?? null;
                        } catch (\Throwable $e) {
                            Notification::make()->title('Instagram\'a gönderilemedi')->body($e->getMessage())->danger()->send();
                            return;
                        }
                    }

                    $this->record->messages()->create([
                        'role'        => 'admin',
                        'content'     => $content,
                        'external_id' => $externalId,
                    ]);
                    $this->record->update([
                        'bot_paused'      => (bool) $data['pause_bot'],
                        'needs_human'     => false,
                        'message_count'   => $this->record->messages()->count(),
                        'last_message_at' => now(),
                    ]);
                    Notification::make()->title('Yanıt gönderildi')->success()->send();
                }),

            Actions\Action::make('toggleBot')
                ->label(fn () => $this->record->bot_paused ? 'Botu yeniden başlat' : 'Botu durdur')
                ->icon(fn () => $this->record->bot_paused ? 'heroicon-o-play' : 'heroicon-o-pause')
                ->color(fn () => $this->record->bot_paused ? 'success' : 'warning')
                ->action(function () {
                    $this->record->update(['bot_paused' => !$this->record->bot_paused]);
                }),

            Actions\Action::make('resolve')
                ->label('Çözüldü')
                ->icon('heroicon-o-check')
                ->color('gray')
                ->visible(fn () => $this->record->needs_human)
                ->action(fn () => $this->record->update(['needs_human' => false])),

            Actions\DeleteAction::make(),
        ];
    }
}
