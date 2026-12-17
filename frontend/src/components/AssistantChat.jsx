import React, { useState, useRef, useEffect } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { MessageSquare, X, Send, Sparkles, Loader2, AlertCircle, RotateCcw } from 'lucide-react';
import { cpApi } from '../services/api';

const SUGGESTED_QUESTIONS = [
  'Bagaimana cara mencari SPKLU terdekat?',
  'Apa arti Support, Confidence, dan Lift dengan contoh sederhana?',
  'Provinsi mana yang memiliki SPKLU terbanyak?',
  'Apakah website menampilkan status konektor kosong real-time?'
];

const INITIAL_MESSAGE = {
  id: 'welcome',
  role: 'model',
  text: 'Halo! Saya ChargePattern Assistant. Tanya saya tentang pencarian SPKLU, statistik dataset, atau cara membaca Analisis Pola SPKLU.'
};

export default function AssistantChat() {
  const [open, setOpen] = useState(false);
  const [messages, setMessages] = useState([INITIAL_MESSAGE]);
  const [input, setInput] = useState('');
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');
  const scrollEndRef = useRef(null);

  useEffect(() => {
    if (open) {
      scrollEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }
  }, [messages, loading, open]);

  const sendMessage = async (textToSend) => {
    const clean = (textToSend ?? input).trim();
    if (!clean || loading) return;

    setErrorMsg('');
    const userMsg = { id: `u-${Date.now()}`, role: 'user', text: clean };
    const nextMessages = [...messages, userMsg];
    setMessages(nextMessages);
    setInput('');
    setLoading(true);

    try {
      const historyPayload = nextMessages
        .filter((m) => m.id !== 'welcome')
        .slice(-6)
        .map((m) => ({ role: m.role, text: m.text }));

      const res = await cpApi.askAssistant(clean, historyPayload.slice(0, -1));
      setMessages((prev) => [
        ...prev,
        { id: `m-${Date.now()}`, role: 'model', text: res.reply }
      ]);
    } catch (err) {
      setErrorMsg(err.message || 'Maaf, asisten AI sedang tidak dapat dihubungi.');
    } finally {
      setLoading(false);
    }
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    sendMessage();
  };

  const resetChat = () => {
    setMessages([INITIAL_MESSAGE]);
    setErrorMsg('');
  };

  const showSuggestions = messages.length <= 1 && !loading;

  return (
    <div className="fixed bottom-5 right-5 z-50">
      <AnimatePresence>
        {open && (
          <motion.div
            initial={{ opacity: 0, y: 20, scale: 0.95 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: 18, scale: 0.95 }}
            transition={{ duration: 0.2 }}
            className="mb-3 w-[calc(100vw-2.5rem)] sm:w-[375px] h-[490px] max-h-[75vh] rounded-3xl bg-[#071024]/95 backdrop-blur-xl border border-sky-400/30 shadow-[0_24px_60px_rgba(2,6,23,0.85)] flex flex-col overflow-hidden"
          >
            {/* Header */}
            <div className="px-4 py-3.5 bg-gradient-to-r from-sky-500/15 to-cyan-400/10 border-b border-sky-400/20 flex items-center justify-between gap-2">
              <div className="flex items-center gap-2.5">
                <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-400 to-cyan-300 text-slate-950 flex items-center justify-center shadow-[0_0_16px_rgba(34,211,238,0.4)]">
                  <Sparkles className="w-4 h-4" />
                </div>
                <div>
                  <div className="font-display text-sm font-bold text-white leading-tight">
                    ChargePattern Assistant
                  </div>
                  <div className="text-[11px] text-cyan-300/85">
                    Asisten SPKLU &amp; Analisis Data
                  </div>
                </div>
              </div>

              <div className="flex items-center gap-1">
                <button
                  type="button"
                  onClick={resetChat}
                  title="Mulai ulang percakapan"
                  className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 transition-colors"
                >
                  <RotateCcw className="w-4 h-4" />
                </button>
                <button
                  type="button"
                  onClick={() => setOpen(false)}
                  aria-label="Tutup ChargePattern Assistant"
                  className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 transition-colors"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>

            {/* Messages */}
            <div
              className="flex-1 overflow-y-auto px-4 py-3.5 space-y-3 text-xs leading-relaxed"
              data-lenis-prevent
            >
              {messages.map((m) => (
                <div
                  key={m.id}
                  className={`flex ${m.role === 'user' ? 'justify-end' : 'justify-start'}`}
                >
                  <div
                    className={`max-w-[85%] rounded-2xl px-3.5 py-2.5 whitespace-pre-line ${
                      m.role === 'user'
                        ? 'bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-medium rounded-br-md'
                        : 'bg-slate-900/90 border border-slate-700/70 text-slate-200 rounded-bl-md'
                    }`}
                  >
                    {m.text}
                  </div>
                </div>
              ))}

              {showSuggestions && (
                <div className="pt-1 space-y-1.5">
                  <div className="text-[11px] font-medium text-slate-400">
                    Pertanyaan rekomendasi:
                  </div>
                  <div className="flex flex-col gap-1.5">
                    {SUGGESTED_QUESTIONS.map((q) => (
                      <button
                        key={q}
                        type="button"
                        onClick={() => sendMessage(q)}
                        className="text-left px-3 py-2 rounded-xl bg-slate-900/70 hover:bg-sky-500/15 border border-slate-700/70 hover:border-cyan-400/45 text-[11.5px] text-cyan-200 transition-colors"
                      >
                        {q}
                      </button>
                    ))}
                  </div>
                </div>
              )}

              {loading && (
                <div className="flex justify-start">
                  <div className="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-2xl bg-slate-900/90 border border-slate-700/70 text-cyan-200">
                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                    <span>Menyiapkan jawaban...</span>
                  </div>
                </div>
              )}

              {errorMsg && (
                <div className="p-3 rounded-2xl bg-red-500/10 border border-red-400/35 text-red-200 flex items-start gap-2">
                  <AlertCircle className="w-4 h-4 text-red-300 shrink-0 mt-0.5" />
                  <span>{errorMsg}</span>
                </div>
              )}

              <div ref={scrollEndRef} />
            </div>

            {/* Input */}
            <form
              onSubmit={handleSubmit}
              className="p-3 border-t border-slate-800/90 bg-slate-950/70 flex items-center gap-2"
            >
              <input
                type="text"
                value={input}
                onChange={(e) => setInput(e.target.value)}
                placeholder="Tulis pertanyaan Anda..."
                maxLength={500}
                disabled={loading}
                className="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700/80 text-xs text-white placeholder:text-slate-500 focus:outline-none focus:border-cyan-400 disabled:opacity-60"
              />
              <button
                type="submit"
                disabled={loading || !input.trim()}
                aria-label="Kirim pesan"
                className="p-2.5 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-bold disabled:opacity-40 transition-opacity"
              >
                <Send className="w-4 h-4" />
              </button>
            </form>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Floating Toggle Button */}
      <motion.button
        whileHover={{ scale: 1.05 }}
        whileTap={{ scale: 0.96 }}
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-label="Buka ChargePattern Assistant"
        className="ml-auto inline-flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-bold text-xs shadow-[0_14px_34px_rgba(14,165,233,0.45)] hover:shadow-[0_18px_40px_rgba(34,211,238,0.6)] transition-shadow"
      >
        {open ? <X className="w-4 h-4" /> : <MessageSquare className="w-4 h-4" />}
        <span>{open ? 'Tutup AI' : 'ChargePattern Assistant'}</span>
      </motion.button>
    </div>
  );
}
