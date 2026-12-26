import React, { useEffect, useState } from "react";
import { Link, router, usePage } from "@inertiajs/react";

const resolveLogoUrl = (logo) => {
  if (!logo) return null;
  if (/^https?:\/\//i.test(logo)) return logo;
  const cleaned = String(logo)
    .replace(/^\/?storage\//, "")
    .replace(/^\/+/, "");
  return `/storage/${cleaned}`;
};

export default function MobileSuperAppHero({
  company,
  posts = [],
  onOpenTracking,
}) {
  const { auth } = usePage().props;
  const user = auth?.user;
  const [searchQuery, setSearchQuery] = useState("");
  const [logoError, setLogoError] = useState(false);

  const companyName = company?.nama || "Al-Fatih Solution";
  const companySlogan = company?.slogan || "Software House & IT Solution";
  const whatsappNumber = company?.whatsapp || "6281234567890";
  const logoUrl = resolveLogoUrl(company?.logo);

  useEffect(() => {
    setLogoError(false);
  }, [company?.logo]);

  const getGreeting = () => {
    const hour = new Date().getHours();
    if (hour < 11) return "Selamat pagi,";
    if (hour < 15) return "Selamat siang,";
    if (hour < 18) return "Selamat sore,";
    return "Selamat malam,";
  };

  const handleSearch = (e) => {
    e.preventDefault();
    router.get("/berita", searchQuery.trim() ? { q: searchQuery.trim() } : {});
  };

  return (
    <section className="lg:hidden bg-gradient-to-b from-indigo-50/90 via-slate-50 to-slate-50 px-4 pt-4 pb-5 border-b border-slate-200/70">
      {/* 1. Baris Header & Bantuan */}
      <div className="flex items-center justify-between gap-2 mb-3.5">
        <div className="flex items-center gap-2 min-w-0">
          {logoUrl && !logoError ? (
            <img
              src={logoUrl}
              alt={companyName}
              onError={() => setLogoError(true)}
              className="w-8 h-8 rounded-lg object-contain bg-white p-1 border border-slate-200 shrink-0"
            />
          ) : (
            <div className="w-8 h-8 rounded-lg bg-indigo-600 text-white font-extrabold text-xs flex items-center justify-center shrink-0">
              {companyName.slice(0, 2).toUpperCase()}
            </div>
          )}
          <span className="font-extrabold text-base text-slate-900 truncate">
            {companyName}
          </span>
        </div>

        <a
          href={`https://wa.me/${whatsappNumber}?text=Halo%20Admin%20${encodeURIComponent(companyName)},%20saya%20butuh%20bantuan`}
          target="_blank"
          rel="noopener noreferrer"
          className="shrink-0 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-semibold text-slate-700 shadow-xs active:scale-95 transition"
        >
          <span>Bantuan</span>
          <span className="text-indigo-600 font-bold">&rsaquo;</span>
        </a>
      </div>

      {/* 2. Baris Sapaan Pengguna & Pintasan Portal */}
      <div className="flex items-center justify-between gap-3 mb-3.5">
        <div className="flex items-center gap-2.5 min-w-0">
          <div className="relative shrink-0">
            <div className="w-10 h-10 rounded-full bg-gradient-to-tr from-indigo-600 to-blue-500 text-white font-bold text-xs flex items-center justify-center shadow-sm">
              {user?.name ? user.name.slice(0, 2).toUpperCase() : "AF"}
            </div>
            <span className="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-emerald-500 border-2 border-white" />
          </div>
          <div className="min-w-0">
            <p className="text-[11px] text-slate-500 leading-none">
              {getGreeting()}
            </p>
            <p className="text-sm font-extrabold text-slate-900 truncate mt-1">
              {user?.name || "Sahabat Al-Fatih"}
            </p>
          </div>
        </div>

        <a href="/admin" className="text-right shrink-0 group">
          <span className="block text-[10px] text-slate-500">Area Klien</span>
          <span className="inline-flex items-center gap-1 text-xs font-bold text-blue-600 group-active:opacity-75">
            {user ? "Buka Dasbor" : "Hubungkan"}
            <span className="w-5 h-5 rounded-full bg-amber-400/20 text-amber-600 inline-flex items-center justify-center text-[11px]">
              ★
            </span>
          </span>
        </a>
      </div>

      {/* 3. Search Bar */}
      <form onSubmit={handleSearch} className="mb-4">
        <div className="relative">
          <input
            type="text"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder="Apa yang Anda butuhkan?"
            className="w-full rounded-2xl bg-white border border-slate-200/90 pl-4 pr-10 py-2.5 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 outline-none"
          />
          <button
            type="submit"
            aria-label="Cari"
            className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600"
          >
            <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
            </svg>
          </button>
        </div>
      </form>

      {/* 4. Kartu Utama Berborder Gradasi */}
      <div className="rounded-2xl p-[1.5px] bg-gradient-to-r from-emerald-500 via-teal-500 to-blue-600 shadow-sm mb-5">
        <div className="bg-white rounded-[14.5px] overflow-hidden">
          <div className="bg-gradient-to-r from-emerald-500 via-teal-500 to-blue-600 px-3.5 py-2 flex items-center justify-between text-white text-[11px] font-semibold">
            <span className="inline-flex items-center gap-1.5">
              <span className="w-2 h-2 rounded-full bg-white animate-pulse" />
              Status Layanan • Aktif
            </span>
            <span className="text-[10px] opacity-90">{companySlogan}</span>
          </div>

          <div className="grid grid-cols-3 gap-y-4 gap-x-2 px-3 pt-4 pb-3 text-center">
            <a href="/#layanan" className="flex flex-col items-center gap-1.5 group">
              <span className="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center group-active:scale-95 transition">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
              </span>
              <span className="text-[11px] font-semibold text-slate-700 leading-tight">
                Jasa Web & App
              </span>
            </a>

            <button
              type="button"
              onClick={onOpenTracking}
              className="flex flex-col items-center gap-1.5 group cursor-pointer"
            >
              <span className="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-active:scale-95 transition">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63" />
                </svg>
              </span>
              <span className="text-[11px] font-semibold text-slate-700 leading-tight">
                Lacak Servis
              </span>
            </button>

            <a href="/#produk" className="flex flex-col items-center gap-1.5 group">
              <span className="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-active:scale-95 transition">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
              </span>
              <span className="text-[11px] font-semibold text-slate-700 leading-tight">
                Modul & Produk
              </span>
            </a>

            <a href="/#portofolio" className="flex flex-col items-center gap-1.5 group">
              <span className="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center group-active:scale-95 transition">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
              </span>
              <span className="text-[11px] font-semibold text-slate-700 leading-tight">
                Portofolio
              </span>
            </a>

            <Link href="/berita" className="flex flex-col items-center gap-1.5 group">
              <span className="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-active:scale-95 transition">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
              </span>
              <span className="text-[11px] font-semibold text-slate-700 leading-tight">
                Tutorial IT
              </span>
            </Link>

            <a href="/#kontak" className="flex flex-col items-center gap-1.5 group">
              <span className="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center group-active:scale-95 transition">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
              </span>
              <span className="text-[11px] font-semibold text-slate-700 leading-tight">
                Konsultasi
              </span>
            </a>
          </div>

          <div className="border-t border-slate-100 px-3.5 py-2.5 bg-slate-50/70">
            <div className="flex items-center justify-between mb-1">
              <span className="text-xs font-bold text-slate-800">
                Aktivitas &amp; Status Anda
              </span>
              <button
                type="button"
                onClick={onOpenTracking}
                className="text-xs font-bold text-slate-500 hover:text-blue-600"
              >
                &rsaquo;
              </button>
            </div>
            <button
              type="button"
              onClick={onOpenTracking}
              className="flex items-center gap-2 text-[11px] text-slate-600 text-left w-full"
            >
              <span className="w-4 h-4 rounded-full bg-blue-600 text-white inline-flex items-center justify-center text-[10px] font-bold shrink-0">
                i
              </span>
              <span className="truncate">
                Cek progres nota servis atau sambungkan ke akun portal Anda.
              </span>
            </button>
          </div>
        </div>
      </div>

      {/* 5. Media dan Informasi */}
      {posts.length > 0 && (
        <div>
          <div className="flex items-center justify-between mb-2.5">
            <h2 className="text-sm font-extrabold text-slate-900">
              Media dan Informasi
            </h2>
            <Link href="/berita" className="text-[11px] font-semibold text-blue-600">
              Semua &rsaquo;
            </Link>
          </div>

          <div className="flex gap-3 overflow-x-auto pb-1 snap-x snap-mandatory [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            {posts.map((post) => (
              <Link
                key={post.id}
                href={`/berita/${post.slug}`}
                className="snap-start shrink-0 w-[260px] rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 text-white p-3.5 shadow-sm flex flex-col justify-between"
              >
                <div>
                  <span className="inline-block px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-semibold text-sky-200 mb-2">
                    {post.category?.name || "Info & Tutorial"}
                  </span>
                  <h3 className="text-xs font-bold leading-snug line-clamp-2">
                    {post.title}
                  </h3>
                </div>
                <div className="mt-3 pt-2 border-t border-white/10 flex items-center justify-between text-[10px] text-slate-300">
                  <span>{companyName}</span>
                  <span className="text-sky-300 font-semibold">Baca &rarr;</span>
                </div>
              </Link>
            ))}
          </div>
        </div>
      )}
    </section>
  );
}