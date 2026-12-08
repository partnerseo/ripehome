{{-- Not: Filament'in derlenmiş CSS'i özel Tailwind sınıflarını içermediği için stiller satır içi. --}}
<x-filament-panels::page>
    <div wire:poll.10s style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem 2rem;font-size:.875rem">
                <div><span style="opacity:.6">Kanal:</span> {{ $record->channel === 'instagram' ? 'Instagram' : 'Web sitesi' }}@if($record->external_username) (<a href="https://instagram.com/{{ $record->external_username }}" target="_blank" style="text-decoration:underline">{{ '@' . $record->external_username }}</a>)@endif</div>
                @if ($record->channel !== 'instagram')
                    <div><span style="opacity:.6">Dil:</span> {{ strtoupper($record->locale) }}</div>
                @endif
                <div><span style="opacity:.6">Başlangıç:</span> {{ $record->created_at?->format('d.m.Y H:i') }}</div>
                <div><span style="opacity:.6">Bot:</span> {{ $record->bot_paused ? 'Durduruldu' : 'Aktif' }}</div>
                <div><span style="opacity:.6">Temsilci:</span> {{ $record->needs_human ? 'İsteniyor' : '—' }}</div>
                @if ($record->member)
                    <div style="flex-basis:100%"><span style="opacity:.6">Üye:</span> {{ trim($record->member->ad . ' ' . $record->member->soyad) }} @if($record->member->firma) ({{ $record->member->firma }}) @endif — {{ $record->member->email }} {{ $record->member->telefon }}</div>
                @endif
                @if ($record->page_url)
                    <div style="flex-basis:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><span style="opacity:.6">Sayfa:</span> {{ $record->page_url }}</div>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <div style="display:flex;flex-direction:column;gap:.75rem">
                @forelse ($record->messages()->get() as $m)
                    @php
                        $isUser = $m->role === 'user';
                        $label = ['user' => 'Ziyaretçi', 'assistant' => 'Bot', 'admin' => 'Temsilci'][$m->role] ?? $m->role;
                        $bg = ['user' => 'rgba(107,114,128,.12)', 'assistant' => 'rgba(245,158,11,.14)', 'admin' => 'rgba(34,197,94,.16)'][$m->role] ?? 'transparent';
                    @endphp
                    <div style="display:flex;justify-content:{{ $isUser ? 'flex-start' : 'flex-end' }}">
                        <div style="max-width:75%;border-radius:.75rem;padding:.5rem 1rem;font-size:.875rem;background:{{ $bg }}">
                            <div style="margin-bottom:.25rem;font-size:.75rem;font-weight:600;opacity:.6">
                                {{ $label }} · {{ $m->created_at?->format('d.m H:i') }}
                            </div>
                            <div style="white-space:pre-line">{{ $m->content }}</div>
                            @if (!empty($m->products))
                                <div style="margin-top:.5rem;font-size:.75rem">
                                    @foreach ($m->products as $p)
                                        <div>🛍️ {{ $p['name'] ?? '' }} @if(!empty($p['price'])) — ${{ number_format((float) $p['price'], 2, '.', ',') }} @endif</div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p style="font-size:.875rem;opacity:.6">Henüz mesaj yok.</p>
                @endforelse
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
