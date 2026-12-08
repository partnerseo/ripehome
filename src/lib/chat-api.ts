import { getStoredToken } from './auth-api';

function authHeaders(): Record<string, string> {
  const token = getStoredToken();
  return token ? { Authorization: `Bearer ${token}` } : {};
}

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';

export interface ChatProduct {
  id: number;
  name: string;
  price: string | number | null;
  image: string | null;
  url: string;
}

export interface ChatMessage {
  id: number;
  role: 'user' | 'assistant' | 'admin';
  content: string;
  products: ChatProduct[];
  created_at?: string;
  pending?: boolean;
}

export interface SendChatResponse {
  success: boolean;
  session_id: string;
  user_message_id: number;
  messages: ChatMessage[];
  message?: string;
}

export async function sendChatMessage(params: {
  sessionId: string | null;
  message: string;
  locale: string;
  pageUrl: string;
}): Promise<SendChatResponse> {
  const res = await fetch(`${API_URL}/sohbet`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...authHeaders() },
    body: JSON.stringify({
      session_id: params.sessionId,
      message: params.message,
      locale: params.locale,
      page_url: params.pageUrl,
    }),
  });
  if (!res.ok) throw new Error(`chat ${res.status}`);
  return res.json();
}

export async function getChatMessages(sessionId: string, after = 0): Promise<ChatMessage[] | null> {
  const res = await fetch(`${API_URL}/sohbet/${sessionId}?after=${after}`, {
    headers: { Accept: 'application/json', ...authHeaders() },
  });
  if (res.status === 404) return null;
  if (!res.ok) throw new Error(`chat ${res.status}`);
  const data = await res.json();
  return Array.isArray(data?.messages) ? data.messages : [];
}
