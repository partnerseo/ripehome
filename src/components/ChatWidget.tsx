import { useCallback, useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { MessageCircle, X, Send, Lock, Headset } from 'lucide-react';
import { useLang } from '../hooks/useLang';
import { useAuth } from '../context/AuthContext';
import { getChatMessages, sendChatMessage, type ChatMessage, type ChatProduct } from '../lib/chat-api';

// ManyChat benzeri yapay zeka sohbet penceresi.
// Konuşma localStorage'da tutulur; açıkken admin (canlı temsilci) yanıtları için periyodik kontrol yapılır.

const SESSION_KEY = 'ripehome_chat_session';
const MESSAGES_KEY = 'ripehome_chat_messages';
const POLL_MS = 8000;

function loadMessages(): ChatMessage[] {
  try {
    const raw = localStorage.getItem(MESSAGES_KEY);
    const list = raw ? JSON.parse(raw) : [];
    return Array.isArray(list) ? list.filter((m: ChatMessage) => !m.pending) : [];
  } catch {
    return [];
  }
}

function mergeMessages(current: ChatMessage[], incoming: ChatMessage[]): ChatMessage[] {
  const byId = new Map<number, ChatMessage>();
  for (const m of current) if (!m.pending) byId.set(m.id, m);
  for (const m of incoming) byId.set(m.id, m);
  const pending = current.filter((m) => m.pending);
  return [...Array.from(byId.values()).sort((a, b) => a.id - b.id), ...pending];
}

function ProductCard({ product, onNavigate }: { product: ChatProduct; onNavigate: () => void }) {
  const { t } = useTranslation();
  const { openAuthModal } = useAuth();
  const hasPrice = product.price !== null && product.price !== undefined && product.price !== '';

  return (
    <div className="flex gap-3 rounded-xl border border-[#E8E2D9] bg-white p-2">
      <Link to={product.url} onClick={onNavigate} className="shrink-0">
        {product.image ? (
          <img src={product.image} alt="" loading="lazy" className="h-16 w-16 overflow-hidden rounded-lg bg-[#F3EFE9] object-cover" />
        ) : (
          <div className="h-16 w-16 rounded-lg bg-[#F3EFE9]" />
        )}
      </Link>
      <div className="min-w-0 flex-1">
        <Link
          to={product.url}
          onClick={onNavigate}
          className="line-clamp-2 text-sm font-medium text-gray-900 hover:text-[#8B7355]"
        >
          {product.name}
        </Link>
        <div className="mt-1 flex items-center justify-between gap-2">
          {hasPrice ? (
            <span className="text-sm font-semibold text-gray-900">
              {new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'USD' }).format(Number(product.price))}
            </span>
          ) : (
            <button
              type="button"
              onClick={openAuthModal}
              className="inline-flex items-center gap-1 text-xs font-medium text-[#8B7355] hover:underline"
            >
              <Lock className="h-3 w-3" />
              {t('chat.seePrice')}
            </button>
          )}
          <Link to={product.url} onClick={onNavigate} className="text-xs text-gray-500 hover:text-[#8B7355]">
            {t('chat.view')} →
          </Link>
        </div>
      </div>
    </div>
  );
}

export default function ChatWidget() {
  const { t } = useTranslation();
  const lang = useLang();
  const { isAuthenticated } = useAuth();

  const [open, setOpen] = useState(false);
  const [sessionId, setSessionId] = useState<string | null>(() => {
    try { return localStorage.getItem(SESSION_KEY); } catch { return null; }
  });
  const [messages, setMessages] = useState<ChatMessage[]>(loadMessages);
  const [input, setInput] = useState('');
  const [sending, setSending] = useState(false);
  const [error, setError] = useState(false);
  const [unread, setUnread] = useState(false);

  const listRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLTextAreaElement>(null);
  const openRef = useRef(open);
  openRef.current = open;

  // Kalıcılık
  useEffect(() => {
    try { localStorage.setItem(MESSAGES_KEY, JSON.stringify(messages.filter((m) => !m.pending).slice(-100))); } catch { /* noop */ }
  }, [messages]);
  useEffect(() => {
    try {
      if (sessionId) localStorage.setItem(SESSION_KEY, sessionId);
      else localStorage.removeItem(SESSION_KEY);
    } catch { /* noop */ }
  }, [sessionId]);

  // Otomatik kaydırma
  useEffect(() => {
    if (open && listRef.current) listRef.current.scrollTop = listRef.current.scrollHeight;
  }, [messages, open, sending]);

  useEffect(() => {
    if (open) {
      setUnread(false);
      setTimeout(() => inputRef.current?.focus(), 50);
    }
  }, [open]);

  // Sunucudan yeni mesajları çek (admin yanıtları, başka sekmeden gelenler)
  const refresh = useCallback(async () => {
    if (!sessionId) return;
    try {
      const lastId = messages.filter((m) => !m.pending).reduce((max, m) => Math.max(max, m.id), 0);
      const incoming = await getChatMessages(sessionId, lastId);
      if (incoming === null) {
        // Konuşma admin tarafından silinmiş → sıfırla
        setSessionId(null);
        setMessages([]);
        return;
      }
      if (incoming.length) {
        setMessages((cur) => mergeMessages(cur, incoming));
        if (!openRef.current && incoming.some((m) => m.role === 'admin')) setUnread(true);
      }
    } catch { /* sessizce yoksay */ }
  }, [sessionId, messages]);

  useEffect(() => {
    if (!sessionId) return;
    // Kapalıyken daha seyrek kontrol (temsilci yanıtı bildirimi için)
    const id = window.setInterval(refresh, open ? POLL_MS : POLL_MS * 4);
    return () => window.clearInterval(id);
  }, [sessionId, open, refresh]);

  // Giriş/çıkış sonrası fiyat görünürlüğünü güncellemek için geçmişi yeniden çek
  useEffect(() => {
    if (!sessionId) return;
    getChatMessages(sessionId, 0)
      .then((all) => { if (all) setMessages((cur) => mergeMessages(cur.filter((m) => m.pending), all)); })
      .catch(() => {});
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isAuthenticated]);

  const send = async (text: string) => {
    const message = text.trim();
    if (!message || sending) return;

    const tempId = Date.now();
    setMessages((cur) => [...cur, { id: tempId, role: 'user', content: message, products: [], pending: true }]);
    setInput('');
    setSending(true);
    setError(false);

    try {
      const res = await sendChatMessage({
        sessionId,
        message,
        locale: lang,
        pageUrl: window.location.pathname,
      });
      setSessionId(res.session_id);
      setMessages((cur) =>
        mergeMessages(
          cur.filter((m) => m.id !== tempId),
          [{ id: res.user_message_id, role: 'user', content: message, products: [] }, ...res.messages],
        ),
      );
    } catch {
      setMessages((cur) => cur.filter((m) => m.id !== tempId));
      setInput(message);
      setError(true);
    } finally {
      setSending(false);
    }
  };

  const quickReplies: string[] = [
    t('chat.quick.products'),
    t('chat.quick.wholesale'),
    t('chat.quick.price'),
    t('chat.quick.human'),
  ];

  const showQuickReplies = messages.length === 0 && !sending;

  return (
    <>
      {/* Açma butonu — WhatsApp/telefon butonlarının üstünde */}
      {!open && (
        <button
          type="button"
          onClick={() => setOpen(true)}
          aria-label={t('chat.open')}
          className="group fixed bottom-40 right-6 z-50 flex h-14 w-14 items-center justify-center rounded-full bg-gray-900 shadow-lg transition-all duration-300 hover:scale-110 hover:shadow-2xl"
        >
          <MessageCircle className="h-7 w-7 text-white" />
          {unread && <span className="absolute right-0 top-0 h-3.5 w-3.5 rounded-full border-2 border-white bg-red-500" />}
          <span className="pointer-events-none absolute right-full mr-3 whitespace-nowrap rounded-lg bg-gray-900 px-3 py-2 text-sm font-medium text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
            {t('chat.tooltip')}
          </span>
        </button>
      )}

      {open && (
        <div
          role="dialog"
          aria-label={t('chat.title')}
          className="fixed inset-x-3 bottom-3 top-16 z-[60] flex flex-col overflow-hidden rounded-2xl bg-[#F8F6F3] shadow-2xl ring-1 ring-black/5 sm:inset-x-auto sm:right-6 sm:top-auto sm:bottom-6 sm:h-[600px] sm:max-h-[calc(100vh-3rem)] sm:w-[380px]"
        >
          {/* Başlık */}
          <div className="flex items-center gap-3 bg-gradient-to-br from-[#8B7355] to-[#A0826D] px-4 py-3 text-white">
            <div className="flex h-10 w-10 items-center justify-center rounded-full bg-white/20 font-serif text-lg">R</div>
            <div className="min-w-0 flex-1">
              <div className="font-semibold leading-tight">{t('chat.title')}</div>
              <div className="flex items-center gap-1.5 text-xs text-white/80">
                <span className="h-2 w-2 rounded-full bg-green-300" />
                {t('chat.subtitle')}
              </div>
            </div>
            <button
              type="button"
              onClick={() => setOpen(false)}
              aria-label={t('chat.close')}
              className="rounded-full p-1.5 transition hover:bg-white/20"
            >
              <X className="h-5 w-5" />
            </button>
          </div>

          {/* Mesajlar */}
          <div ref={listRef} className="flex-1 space-y-3 overflow-y-auto px-4 py-4">
            <div className="flex justify-start">
              <div className="max-w-[85%] whitespace-pre-line rounded-2xl rounded-bl-sm bg-white px-4 py-2.5 text-sm text-gray-800 shadow-sm">
                {t('chat.welcome')}
              </div>
            </div>

            {messages.map((m) => {
              const mine = m.role === 'user';
              return (
                <div key={m.id} className={`flex flex-col ${mine ? 'items-end' : 'items-start'}`}>
                  {m.role === 'admin' && (
                    <span className="mb-1 inline-flex items-center gap-1 text-xs text-gray-500">
                      <Headset className="h-3 w-3" /> {t('chat.agent')}
                    </span>
                  )}
                  {m.content && (
                    <div
                      className={`max-w-[85%] whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-sm shadow-sm ${
                        mine
                          ? `rounded-br-sm bg-gray-900 text-white ${m.pending ? 'opacity-60' : ''}`
                          : m.role === 'admin'
                            ? 'rounded-bl-sm bg-[#EEF6EE] text-gray-800'
                            : 'rounded-bl-sm bg-white text-gray-800'
                      }`}
                    >
                      {m.content}
                    </div>
                  )}
                  {m.products?.length > 0 && (
                    <div className="mt-2 w-[85%] space-y-2">
                      {m.products.map((p) => (
                        <ProductCard key={p.id} product={p} onNavigate={() => setOpen(window.innerWidth >= 640)} />
                      ))}
                    </div>
                  )}
                </div>
              );
            })}

            {sending && (
              <div className="flex justify-start">
                <div className="flex gap-1 rounded-2xl rounded-bl-sm bg-white px-4 py-3 shadow-sm">
                  <span className="h-2 w-2 animate-bounce rounded-full bg-gray-400 [animation-delay:-0.3s]" />
                  <span className="h-2 w-2 animate-bounce rounded-full bg-gray-400 [animation-delay:-0.15s]" />
                  <span className="h-2 w-2 animate-bounce rounded-full bg-gray-400" />
                </div>
              </div>
            )}

            {showQuickReplies && (
              <div className="flex flex-wrap gap-2 pt-1">
                {quickReplies.map((q) => (
                  <button
                    key={q}
                    type="button"
                    onClick={() => send(q)}
                    className="rounded-full border border-[#8B7355] bg-white px-3 py-1.5 text-xs font-medium text-[#8B7355] transition hover:bg-[#8B7355] hover:text-white"
                  >
                    {q}
                  </button>
                ))}
              </div>
            )}

            {error && <p className="text-center text-xs text-red-600">{t('chat.error')}</p>}
          </div>

          {/* Giriş alanı */}
          <form
            onSubmit={(e) => { e.preventDefault(); send(input); }}
            className="flex items-end gap-2 border-t border-[#E8E2D9] bg-white px-3 py-3"
          >
            <textarea
              ref={inputRef}
              value={input}
              onChange={(e) => setInput(e.target.value.slice(0, 1000))}
              onKeyDown={(e) => {
                if (e.key === 'Enter' && !e.shiftKey && !e.nativeEvent.isComposing) {
                  e.preventDefault();
                  send(input);
                }
              }}
              rows={1}
              placeholder={t('chat.placeholder')}
              className="max-h-28 min-h-[42px] flex-1 resize-none rounded-xl border border-[#E8E2D9] bg-[#F8F6F3] px-3 py-2.5 text-sm outline-none focus:border-[#8B7355]"
            />
            <button
              type="submit"
              disabled={!input.trim() || sending}
              aria-label={t('chat.send')}
              className="flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl bg-gray-900 text-white transition hover:bg-gray-800 disabled:opacity-40"
            >
              <Send className="h-4 w-4 rtl:-scale-x-100" />
            </button>
          </form>
          <div className="bg-white pb-2 text-center text-[10px] text-gray-400">{t('chat.disclaimer')}</div>
        </div>
      )}
    </>
  );
}
