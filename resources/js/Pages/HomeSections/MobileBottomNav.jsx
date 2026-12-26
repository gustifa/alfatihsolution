import React from "react";
import { Link, usePage } from "@inertiajs/react";

export default function MobileBottomNav({ onOpenTracking }) {
  const { url, props } = usePage();
  const isLoggedIn = Boolean(props?.auth?.user);

  const cleanPath = (url || "/").split("#")[0].split("?")[0];
  const isHome = cleanPath === "/";
  const isBlog = cleanPath.startsWith("/berita");
  const isSaved = cleanPath.startsWith("/tersimpan");

  return (
    <nav
      aria-label="Navigasi Bawah Mobile"
      className="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-6px_22px_rgba(15,23,42,0.08)] pb-[env(safe-area-inset-bottom)]"
    >
      <div className="grid grid-cols-5 items-end max-w-md mx-auto px-1 pt-1.5 pb-2">
        {/* 1. Beranda */}
        <Link
          href="/"
          aria-current={isHome ? "page" : undefined}
          className={`flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] transition ${
            isHome
              ? "text-blue-600 font-bold"
              : "text-slate-500 font-medium hover:text-slate-800"
          }`}
        >
          <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
          </svg>
          <span>Beranda</span>
        </Link>

        {/* 2. Layanan */}
        <a
          href="/#layanan"
          className="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-medium text-slate-500 hover:text-blue-600 transition"
        >
          <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
          </svg>
          <span>Layanan</span>
        </a>

        {/* 3. Tombol Tengah Menonjol: Lacak Tiket Servis */}
        <button
          type="button"
          onClick={onOpenTracking}
          className="flex flex-col items-center justify-center -mt-6 group cursor-pointer"
        >
          <span className="w-14 h-14 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-600/35 border-4 border-white flex items-center justify-center group-active:scale-95 transition">
            <svg className="w-6 h-6" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
            </svg>
          </span>
          <span className="text-[10px] font-bold text-blue-700 mt-0.5">
            Cek Tiket
          </span>
        </button>

        {/* 4. Artikel / Blog */}
        <Link
          href="/berita"
          aria-current={isBlog ? "page" : undefined}
          className={`flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] transition ${
            isBlog
              ? "text-blue-600 font-bold"
              : "text-slate-500 font-medium hover:text-slate-800"
          }`}
        >
          <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
          </svg>
          <span>Artikel</span>
        </Link>

        {/* 5. Tersimpan / Portal Admin */}
        {isLoggedIn ? (
          <Link
            href="/tersimpan"
            aria-current={isSaved ? "page" : undefined}
            className={`flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] transition ${
              isSaved
                ? "text-blue-600 font-bold"
                : "text-slate-500 font-medium hover:text-slate-800"
            }`}
          >
            <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
            </svg>
            <span>Tersimpan</span>
          </Link>
        ) : (
          <a
            href="/admin"
            className="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-medium text-slate-500 hover:text-blue-600 transition"
          >
            <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            <span>Masuk</span>
          </a>
        )}
      </div>
    </nav>
  );
}