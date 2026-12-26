import React, { useEffect, useState } from "react";
import { Link, usePage } from "@inertiajs/react";
import { motion } from "framer-motion";

function resolveLogoUrl(raw) {
  if (!raw || typeof raw !== "string") return null;
  const trimmed = raw.trim();
  if (!trimmed) return null;
  if (/^https?:\/\//i.test(trimmed)) return trimmed;

  const clean = trimmed.replace(/^\/+/, "");
  if (clean.startsWith("storage/")) return `/${clean}`;
  return `/storage/${clean}`;
}

export default function Navbar() {
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);
  const [logoError, setLogoError] = useState(false);

  const { url, props } = usePage();
  const { profil, auth } = props || {};

  const namaPerusahaan = profil?.nama || "Al-Fatih Solution";
  const slogan = profil?.slogan || "Software House & IT Solution";
  const logoUrl = resolveLogoUrl(profil?.logo);

  useEffect(() => {
    setLogoError(false);
  }, [profil?.logo]);

  const inisialBrand = namaPerusahaan
    .split(" ")
    .filter(Boolean)
    .map((kata) => kata[0])
    .join("")
    .substring(0, 3)
    .toUpperCase() || "AFS";

  const navMenus = [
    { label: "Beranda", href: "/" },
    { label: "Tentang Kami", href: "/tentang-kami" },
    { label: "Layanan", href: "/#layanan" },
    { label: "Portofolio", href: "/#portofolio" },
    { label: "Produk & Modul", href: "/#modul" },
    { label: "Blog & Tutorial", href: "/berita" },
  ];

  const cleanUrl = (url || "/").split("#")[0].split("?")[0];

  const isActive = (href) => {
    if (href === "/") return cleanUrl === "/";
    if (href.startsWith("/#")) return false;
    return cleanUrl.startsWith(href);
  };

  const renderNavItem = (item, mobile = false) => {
    const active = isActive(item.href);
    const className = mobile
      ? `block px-3 py-2.5 rounded-lg text-base font-medium transition ${
          active
            ? "bg-slate-700 text-blue-400 font-bold"
            : "text-slate-200 hover:bg-slate-700 hover:text-blue-400"
        }`
      : `transition ${
          active
            ? "text-blue-400 font-bold"
            : "text-slate-200 hover:text-blue-400"
        }`;

    if (item.href.startsWith("/#")) {
      return (
        <a
          href={item.href}
          onClick={() => mobile && setIsMobileMenuOpen(false)}
          className={className}
        >
          {item.label}
        </a>
      );
    }

    return (
      <Link
        href={item.href}
        aria-current={active ? "page" : undefined}
        onClick={() => mobile && setIsMobileMenuOpen(false)}
        className={className}
      >
        {item.label}
      </Link>
    );
  };

  return (
    <nav
      aria-label="Navigasi Utama"
      className="bg-slate-900 text-white shadow-lg sticky top-0 z-50 border-b border-slate-800"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex justify-between h-20 items-center">
          {/* KIRI: Logo dan Nama Perusahaan Dinamis */}
          <Link href="/" className="flex items-center space-x-3 md:space-x-4 group">
            {logoUrl && !logoError ? (
              <img
                src={logoUrl}
                alt={`Logo ${namaPerusahaan}`}
                onError={() => setLogoError(true)}
                className="w-11 h-11 md:w-12 md:h-12 object-contain bg-white rounded-xl p-1 shadow-sm group-hover:scale-105 transition"
              />
            ) : (
              <div className="w-11 h-11 md:w-12 md:h-12 bg-blue-600 rounded-xl flex items-center justify-center text-white font-extrabold text-sm shadow-sm group-hover:bg-blue-500 transition">
                {inisialBrand}
              </div>
            )}
            <div>
              <span className="block text-sm md:text-lg font-extrabold tracking-wide uppercase line-clamp-1">
                {namaPerusahaan}
              </span>
              <p className="text-[11px] md:text-xs text-slate-300 line-clamp-1">
                {slogan}
              </p>
            </div>
          </Link>

          {/* KANAN: Menu Desktop */}
          <div className="hidden lg:flex space-x-6 text-sm font-medium items-center">
            {navMenus.map((item, idx) => (
              <React.Fragment key={idx}>{renderNavItem(item, false)}</React.Fragment>
            ))}

            {auth?.user ? (
              <a
                href="/admin"
                className="bg-blue-600 text-white px-5 py-2.5 rounded-full font-bold hover:bg-blue-500 transition shadow-md truncate max-w-[170px]"
              >
                Dashboard ({auth.user.name})
              </a>
            ) : (
              <a
                href="/#kontak"
                className="bg-blue-600 text-white px-5 py-2.5 rounded-full font-bold hover:bg-blue-500 transition shadow-md"
              >
                Konsultasi
              </a>
            )}
          </div>

          {/* Tombol Mobile */}
          <div className="lg:hidden flex items-center">
            <button
              type="button"
              onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
              className="text-slate-200 hover:text-white focus:outline-none p-2 cursor-pointer"
              aria-label="Toggle Menu"
              aria-expanded={isMobileMenuOpen}
            >
              <svg
                className="w-7 h-7"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                {isMobileMenuOpen ? (
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={2}
                    d="M6 18L18 6M6 6l12 12"
                  />
                ) : (
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={2}
                    d="M4 6h16M4 12h16M4 18h16"
                  />
                )}
              </svg>
            </button>
          </div>
        </div>
      </div>

      {/* Dropdown Menu Mobile */}
      {isMobileMenuOpen && (
        <motion.div
          initial={{ opacity: 0, height: 0 }}
          animate={{ opacity: 1, height: "auto" }}
          className="lg:hidden bg-slate-800 px-4 pt-2 pb-6 space-y-2 shadow-inner border-t border-slate-700"
        >
          {navMenus.map((item, idx) => (
            <React.Fragment key={idx}>{renderNavItem(item, true)}</React.Fragment>
          ))}

          {auth?.user ? (
            <a
              href="/admin"
              className="block mt-4 text-center bg-blue-600 text-white px-5 py-3 rounded-full font-bold hover:bg-blue-500 transition shadow-lg"
            >
              Dashboard ({auth.user.name})
            </a>
          ) : (
            <a
              href="/#kontak"
              onClick={() => setIsMobileMenuOpen(false)}
              className="block mt-4 text-center bg-blue-600 text-white px-5 py-3 rounded-full font-bold hover:bg-blue-500 transition shadow-lg"
            >
              Konsultasi Sekarang
            </a>
          )}
        </motion.div>
      )}
    </nav>
  );
}