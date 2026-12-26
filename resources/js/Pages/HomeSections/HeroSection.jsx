import React from "react";
import { motion } from "framer-motion";

export default function HeroSection({ company, onOpenTracking }) {
  const containerVariants = {
    hidden: { opacity: 0 },
    visible: {
      opacity: 1,
      transition: {
        staggerChildren: 0.12,
        delayChildren: 0.05,
      },
    },
  };

  const fadeUpVariants = {
    hidden: { opacity: 0, y: 24 },
    visible: {
      opacity: 1,
      y: 0,
      transition: { duration: 0.55, ease: [0.22, 1, 0.36, 1] },
    },
  };

  const pillarCards = [
    {
      icon: "💻",
      title: "Website Modern",
      desc: "Sekolah, UMKM, Portal",
    },
    {
      icon: "📱",
      title: "Aplikasi Khusus",
      desc: "Sistem Kasir & Presensi",
    },
    {
      icon: "📚",
      title: "Modul Ajar IT",
      desc: "Materi & LKPD Lengkap",
    },
    {
      icon: "🛠️",
      title: "Servis & Jaringan",
      desc: "Pantau Nota Online",
    },
  ];

  return (
    <section className="relative pt-16 pb-20 md:pt-24 md:pb-32 overflow-hidden bg-gradient-to-b from-blue-50/70 via-white to-slate-50">
      {/* Efek Lingkaran Blur Latar Belakang dengan Animasi Breathing */}
      <motion.div
        animate={{
          scale: [1, 1.15, 1],
          opacity: [0.4, 0.7, 0.4],
        }}
        transition={{
          duration: 6,
          repeat: Infinity,
          ease: "easeInOut",
        }}
        className="absolute top-1/4 left-1/2 -translate-x-1/2 w-[28rem] h-[28rem] bg-blue-400/20 rounded-full blur-3xl pointer-events-none -z-0"
      />

      <motion.div
        variants={containerVariants}
        initial="hidden"
        animate="visible"
        className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10"
      >
        {/* Tagline Badge */}
        <motion.div
          variants={fadeUpVariants}
          className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold mb-6 shadow-sm"
        >
          <span className="w-2 h-2 rounded-full bg-blue-600 animate-pulse" />
          {company?.heroTagline ||
            "Solusi Pembuatan Web, Aplikasi, Modul Ajar & Servis IT"}
        </motion.div>

        {/* Judul Utama */}
        <motion.h1
          variants={fadeUpVariants}
          className="text-3xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight max-w-4xl mx-auto leading-[1.15]"
        >
          {company?.heroTitle ||
            "Tingkatkan Produktivitas Digital & Kebutuhan Teknologi Anda"}
        </motion.h1>

        {/* Subtitle */}
        <motion.p
          variants={fadeUpVariants}
          className="mt-6 text-sm sm:text-lg text-slate-600 max-w-2xl mx-auto leading-relaxed"
        >
          {company?.heroSubtitle ||
            "Mulai dari perancangan website profesional, aplikasi khusus kasir/sekolah, modul kurikulum merdeka siap pakai, hingga perbaikan komputer transparan."}
        </motion.p>

        {/* Tombol Panggilan Aksi (CTA) */}
        <motion.div
          variants={fadeUpVariants}
          className="mt-9 flex flex-col sm:flex-row items-center justify-center gap-4"
        >
          <motion.a
            whileHover={{ y: -3, scale: 1.02 }}
            whileTap={{ scale: 0.97 }}
            href="/#kontak"
            className="w-full sm:w-auto px-8 py-4 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-2xl shadow-lg shadow-blue-600/30 transition-colors flex items-center justify-center gap-2"
          >
            Pesan Layanan / Konsultasi &rarr;
          </motion.a>
          <motion.button
            type="button"
            whileHover={{ y: -3, scale: 1.02 }}
            whileTap={{ scale: 0.97 }}
            onClick={onOpenTracking}
            className="w-full sm:w-auto px-8 py-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-bold text-sm rounded-2xl shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer"
          >
            <span aria-hidden="true">🛠️</span> Cek Status Nota Servis
          </motion.button>
        </motion.div>

        {/* 4 Pilar Kartu Layanan Unggulan */}
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto mt-16 pt-10 border-t border-slate-200">
          {pillarCards.map((card, idx) => (
            <motion.div
              key={idx}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{
                duration: 0.45,
                delay: 0.45 + idx * 0.1,
                ease: "easeOut",
              }}
              whileHover={{
                y: -6,
                transition: { duration: 0.2 },
              }}
              className="group p-5 rounded-2xl bg-white border border-slate-200/80 text-left shadow-sm hover:shadow-lg hover:shadow-blue-500/10 hover:border-blue-200 transition-colors"
            >
              <span
                aria-hidden="true"
                className="text-2xl mb-1.5 inline-block group-hover:scale-110 transition-transform"
              >
                {card.icon}
              </span>
              <h2 className="font-bold text-slate-900 text-sm group-hover:text-blue-600 transition-colors">
                {card.title}
              </h2>
              <p className="text-[11px] text-slate-500 mt-0.5">{card.desc}</p>
            </motion.div>
          ))}
        </div>
      </motion.div>
    </section>
  );
}