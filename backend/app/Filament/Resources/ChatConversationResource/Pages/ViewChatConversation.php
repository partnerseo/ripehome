<?php

namespace App\Filament\Resources\ChatConversationResource\Pages;

use App\Filament\Resources\ChatConversationResource;
use App\Models\ChatConversation;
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
                    $this->record->messages()->create([
                        'role'    => 'admin',
                        'content' => trim($data['content']),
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
