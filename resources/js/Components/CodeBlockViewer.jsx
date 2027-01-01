import React, { useEffect, useRef, useState } from "react";

function decodeHtmlEntities(text) {
  if (!text || typeof document === "undefined") return text;
  const textarea = document.createElement("textarea");
  textarea.innerHTML = text;
  return textarea.value;
}

function sanitizeCodeContent(raw) {
  if (!raw || typeof raw !== "string") return "";

  const withBreaks = raw
    .replace(/<\s*br\s*\/?>/gi, "\n")
    .replace(/<\/\s*(p|div|li|tr)\s*>/gi, "\n");

  const stripped = /<[a-z][\s\S]*>/i.test(withBreaks)
    ? withBreaks.replace(/<[^>]+>/g, "")
    : withBreaks;

  return decodeHtmlEntities(stripped)
    .replace(/\r\n/g, "\n")
    .replace(/\n{3,}/g, "\n\n")
    .trimEnd();
}

export default function CodeBlockViewer({
  code = "",
  language = "Code / Script",
  defaultVisible = true,
}) {
  const [isVisible, setIsVisible] = useState(defaultVisible);
  const [copied, setCopied] = useState(false);
  const copyTimeoutRef = useRef(null);

  const normalizedCode = sanitizeCodeContent(code);
  const lineCount = normalizedCode ? normalizedCode.split("\n").length : 0;

  useEffect(() => {
    return () => {
      if (copyTimeoutRef.current) {
        clearTimeout(copyTimeoutRef.current);
      }
    };
  }, []);

  const triggerCopiedFeedback = () => {
    setCopied(true);
    if (copyTimeoutRef.current) {
      clearTimeout(copyTimeoutRef.current);
    }
    copyTimeoutRef.current = setTimeout(() => {
      setCopied(false);
    }, 2000);
  };

  const handleCopy = async () => {
    if (!normalizedCode) return;

    try {
      if (typeof navigator !== "undefined" && navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(normalizedCode);
        triggerCopiedFeedback();
        return;
      }
      throw new Error("Clipboard API unavailable");
    } catch {
      if (typeof document === "undefined") return;

      try {
        const textarea = document.createElement("textarea");
        textarea.value = normalizedCode;
        textarea.setAttribute("readonly", "");
        textarea.style.position = "fixed";
        textarea.style.opacity = "0";
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand("copy");
        document.body.removeChild(textarea);
        triggerCopiedFeedback();
      } catch {
        // Gagal menyalin secara otomatis
      }
    }
  };

  return (
    <div className="my-6 rounded-2xl overflow-hidden border border-slate-800 bg-slate-950 shadow-lg not-prose min-w-0">
      {/* Header Bar Blok Kode */}
      <div className="flex items-center justify-between px-4 py-2.5 bg-slate-900 border-b border-slate-800 text-xs">
        <div className="flex items-center gap-2 min-w-0">
          <div aria-hidden="true" className="flex items-center gap-1.5 mr-1 shrink-0">
            <span className="w-2.5 h-2.5 rounded-full bg-rose-500/80" />
            <span className="w-2.5 h-2.5 rounded-full bg-amber-500/80" />
            <span className="w-2.5 h-2.5 rounded-full bg-emerald-500/80" />
          </div>
          <span className="font-mono font-semibold text-slate-300 uppercase tracking-wider truncate">
            {language}
          </span>
          <span className="text-slate-500 hidden sm:inline shrink-0">
            ({lineCount} baris)
          </span>
        </div>

        {/* Tombol Show/Hide & Copy */}
        <div className="flex items-center gap-2 shrink-0">
          <button
            type="button"
            onClick={() => setIsVisible((prev) => !prev)}
            title={isVisible ? "Sembunyikan Kode" : "Tampilkan Kode"}
            aria-pressed={!isVisible}
            className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium transition cursor-pointer"
          >
            {isVisible ? (
              <>
                <svg className="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                </svg>
                <span className="hidden sm:inline">Sembunyikan</span>
              </>
            ) : (
              <>
                <svg className="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span className="hidden sm:inline">Tampilkan</span>
              </>
            )}
          </button>

          <button
            type="button"
            onClick={handleCopy}
            disabled={!normalizedCode}
            title="Salin Kode"
            className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-semibold transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed ${
              copied
                ? "bg-emerald-600 text-white"
                : "bg-blue-600 hover:bg-blue-500 text-white"
            }`}
          >
            {copied ? (
              <>
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                </svg>
                <span>Tersalin!</span>
              </>
            ) : (
              <>
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                <span>Copy</span>
              </>
            )}
          </button>
        </div>
      </div>

      {/* Isi Kode Utuh */}
      {isVisible ? (
        <pre className="p-4 sm:p-5 overflow-x-auto text-xs sm:text-sm font-mono text-slate-100 leading-relaxed whitespace-pre max-w-full">
          <code>{normalizedCode}</code>
        </pre>
      ) : (
        <button
          type="button"
          onClick={() => setIsVisible(true)}
          className="w-full py-3.5 px-4 text-center text-xs text-slate-400 hover:text-slate-200 bg-slate-950/80 transition flex items-center justify-center gap-2 cursor-pointer"
        >
          <svg className="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
          </svg>
          <span>
            Kode disembunyikan ({lineCount} baris) — Klik ikon mata untuk menampilkan
          </span>
        </button>
      )}
    </div>
  );
}