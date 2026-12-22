import React, { useState } from "react";
import { Link, usePage } from "@inertiajs/react";
import { motion } from "framer-motion";

export default function Navbar() {
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

  // Mengambil data global profil Al-Fatih Solution, auth & URL aktif
  const { url, props } = usePage();
  const { profil, auth } = props;

  const namaPerusahaan = profil?.nama || "Al-Fatih Solution";
  const slogan = profil?.slogan || "Software House & IT Solution";
  const logoUrl = profil?.logo || null;

  // Membuat inisial otomatis (misal: "AFS") jika logo belum diupload di Filament
  const inisialBrand = namaPerusahaan
    .split(" ")
    .map((kata) => kata[0])
    .join("")
    .substring(0, 3)
    .toUpperCase();

  const navMenus = [
    { label: "Beranda", href: "/" },
    { label: "Tentang Kami", href: "/tentang-kami" },
    { label: "Layanan", href: "/#layanan" },
    { label: "Portofolio", href: "/#portofolio" },
    { label: "Produk & Modul", href: "/#produk" },
    { label: "Blog & Tutorial", href: "/berita" },
  ];

  const isActive = (href) => {
    if (href === "/") return url === "/";
    if (href.startsWith("/#")) return false;
    return url.startsWith(href);
  };

  return (
    <nav className="bg-slate-900 text-white shadow-lg sticky top-0 z-50 border-b border-slate-800">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex justify-between h-20 items-center">
          {/* KIRI: Logo dan Nama Perusahaan Dinamis */}
          <Link href="/" className="flex items-center space-x-3 md:space-x-4 group">
            {logoUrl ? (
              <img
                src={logoUrl}
                alt={`Logo ${namaPerusahaan}`}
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
              <Link
                key={idx}
                href={item.href}
                className={`transition ${
                  isActive(item.href)
                    ? "text-blue-400 font-bold"
                    : "text-slate-200 hover:text-blue-400"
                }`}
              >
                {item.label}
              </Link>
            ))}

            {auth?.user ? (
              <a
                href="/admin"
                className="bg-blue-600 text-white px-5 py-2.5 rounded-full font-bold hover:bg-blue-500 transition shadow-md truncate max-w-[170px]"
              >
                Dashboard ({auth.user.name})
              </a>
            ) : (
              <Link
                href="/#kontak"
                className="bg-blue-600 text-white px-5 py-2.5 rounded-full font-bold hover:bg-blue-500 transition shadow-md"
              >
                Konsultasi
              </Link>
            )}
          </div>

          {/* Tombol Mobile */}
          <div className="lg:hidden flex items-center">
            <button
              type="button"
              onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
              className="text-slate-200 hover:text-white focus:outline-none p-2"
              aria-label="Toggle Menu"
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
            <Link
              key={idx}
              href={item.href}
              onClick={() => setIsMobileMenuOpen(false)}
              className={`block px-3 py-2.5 rounded-lg text-base font-medium transition ${
                isActive(item.href)
                  ? "bg-slate-700 text-blue-400 font-bold"
                  : "text-slate-200 hover:bg-slate-700 hover:text-blue-400"
              }`}
            >
              {item.label}
            </Link>
          ))}

          {auth?.user ? (
            <a
              href="/admin"
              className="block mt-4 text-center bg-blue-600 text-white px-5 py-3 rounded-full font-bold hover:bg-blue-500 transition shadow-lg"
            >
              Dashboard ({auth.user.name})
            </a>
          ) : (
            <Link
              href="/#kontak"
              onClick={() => setIsMobileMenuOpen(false)}
              className="block mt-4 text-center bg-blue-600 text-white px-5 py-3 rounded-full font-bold hover:bg-blue-500 transition shadow-lg"
            >
              Konsultasi Sekarang
            </Link>
          )}
        </motion.div>
      )}
    </nav>
  );
}