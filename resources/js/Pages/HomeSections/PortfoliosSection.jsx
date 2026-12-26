import React from "react";
import { motion } from "framer-motion";

function resolvePortfolioImage(raw) {
  if (!raw) return null;
  if (/^https?:\/\//i.test(raw)) return raw;
  const clean = String(raw).replace(/^\/+/, "");
  if (clean.startsWith("storage/")) return `/${clean}`;
  return `/storage/${clean}`;
}

function sanitizeExternalUrl(raw) {
  if (!raw) return null;
  const trimmed = String(raw).trim();
  if (/^https?:\/\//i.test(trimmed)) return trimmed;
  if (/^(javascript|data|vbscript):/i.test(trimmed)) return null;
  return `https://${trimmed.replace(/^\/+/, "")}`;
}

export default function PortfoliosSection({ portfolios = [] }) {
  if (!Array.isArray(portfolios) || portfolios.length === 0) return null;

  return (
    <section id="portofolio" className="py-20 bg-slate-50 overflow-hidden">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Header Section dengan Animasi Reveal */}
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true, amount: 0.25 }}
          transition={{ duration: 0.5, ease: "easeOut" }}
          className="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4"
        >
          <div>
            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-blue-50 text-blue-600 border border-blue-100 mb-3">
              <span className="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse" />
              Showcase Pekerjaan
            </span>
            <h2 className="text-3xl font-extrabold text-slate-900">
              Portofolio Proyek Terselesaikan
            </h2>
            <motion.div
              initial={{ scaleX: 0 }}
              whileInView={{ scaleX: 1 }}
              viewport={{ once: true }}
              transition={{ duration: 0.6, delay: 0.2 }}
              className="h-1 w-20 mt-3 rounded-full bg-gradient-to-r from-blue-600 to-cyan-400 origin-left"
            />
          </div>
          <p className="text-xs sm:text-sm text-slate-500 max-w-sm">
            Bukti hasil pengerjaan proyek dari berbagai klien dan mitra yang
            telah kami layani.
          </p>
        </motion.div>

        {/* Selalu rata tengah untuk 1, 2, atau banyak data */}
        <div className="flex flex-wrap justify-center gap-8">
          {portfolios.map((porto, index) => {
            const imageUrl = resolvePortfolioImage(porto.gambar_utama);
            const demoUrl = sanitizeExternalUrl(porto.url_demo);

            return (
              <motion.div
                key={porto.id}
                initial={{ opacity: 0, y: 30 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, amount: 0.15 }}
                transition={{
                  duration: 0.45,
                  delay: index * 0.12,
                  ease: [0.22, 1, 0.36, 1],
                }}
                whileHover={{
                  y: -8,
                  transition: { duration: 0.25, ease: "easeOut" },
                }}
                className="group w-full sm:w-[calc(50%-1rem)] lg:w-[calc(33.333%-1.5rem)] max-w-md bg-white rounded-3xl overflow-hidden border border-slate-200/80 shadow-sm hover:shadow-2xl hover:shadow-blue-500/10 hover:border-blue-200 transition-colors duration-300 flex flex-col justify-between"
              >
                <div>
                  {/* Area Gambar: object-contain + padding agar logo/mockup tidak terpotong */}
                  <div className="h-52 bg-gradient-to-br from-slate-50 via-blue-50/40 to-cyan-50/40 p-6 overflow-hidden relative flex items-center justify-center border-b border-slate-100">
                    {imageUrl ? (
                      <img
                        src={imageUrl}
                        alt={porto.judul_proyek || "Portofolio Proyek"}
                        loading="lazy"
                        className="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-500 ease-out"
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center text-slate-400 font-bold text-sm">
                        Project Demo
                      </div>
                    )}
                    <span className="absolute top-3.5 left-3.5 text-[10px] font-bold px-3 py-1 bg-white/95 backdrop-blur-sm rounded-lg shadow-sm border border-slate-200/60 text-slate-800">
                      {porto.service?.nama_layanan || "Project"}
                    </span>
                  </div>

                  {/* Konten Deskripsi Proyek */}
                  <div className="p-6">
                    <h3 className="text-base font-bold text-slate-900 mb-2 group-hover:text-blue-600 transition-colors">
                      {porto.judul_proyek}
                    </h3>
                    <p className="text-xs text-slate-500 line-clamp-3 leading-relaxed">
                      {porto.deskripsi}
                    </p>
                  </div>
                </div>

                {/* Tombol Link Demo */}
                <div className="px-6 pb-6">
                  {demoUrl && (
                    <a
                      href={demoUrl}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:text-blue-700"
                    >
                      <span>Kunjungi Demo Proyek</span>
                      <span className="inline-block group-hover:translate-x-1.5 transition-transform duration-200">
                        &rarr;
                      </span>
                    </a>
                  )}
                </div>
              </motion.div>
            );
          })}
        </div>
      </div>
    </section>
  );
}