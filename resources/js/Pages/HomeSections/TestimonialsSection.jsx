import React, { useRef } from "react";
import { motion } from "framer-motion";

export default function TestimonialsSection({ testimonials = [] }) {
  const scrollContainerRef = useRef(null);

  if (!testimonials || testimonials.length === 0) return null;

  const isCarousel = testimonials.length > 3;

  // Fungsi navigasi geser manual (otomatis menyesuaikan lebar kartu layar HP maupun desktop)
  const handleScroll = (direction) => {
    if (scrollContainerRef.current) {
      const card =
        scrollContainerRef.current.querySelector(".testimonial-card");
      const scrollAmount = card ? card.offsetWidth + 24 : 320;
      scrollContainerRef.current.scrollBy({
        left: direction === "next" ? scrollAmount : -scrollAmount,
        behavior: "smooth",
      });
    }
  };

  const renderCardContent = (testi) => (
    <>
      <div className="relative">
        {/* Ornamen Kutip Halus di Pojok Kanan Atas */}
        <span
          aria-hidden="true"
          className="absolute -top-2 right-0 text-5xl font-serif text-blue-500/10 select-none pointer-events-none"
        >
          &rdquo;
        </span>

        {/* Rating Bintang */}
        <div className="flex items-center gap-0.5 text-amber-400 text-sm mb-3">
          {"★".repeat(testi.rating || 5)}
        </div>

        {/* Pesan Testimoni */}
        <p className="text-xs sm:text-sm text-slate-600 italic leading-relaxed mb-6 relative z-10">
          &ldquo;{testi.pesan_testimoni}&rdquo;
        </p>
      </div>

      {/* Identitas Klien */}
      <div className="flex items-center gap-3 pt-4 border-t border-slate-200/70">
        <div className="w-10 h-10 rounded-full bg-gradient-to-br from-blue-600 to-cyan-500 text-white flex items-center justify-center font-bold text-sm flex-shrink-0 shadow-sm">
          {testi.nama_klien ? testi.nama_klien.charAt(0).toUpperCase() : "K"}
        </div>
        <div className="text-left overflow-hidden">
          <h4 className="text-xs sm:text-sm font-bold text-slate-900 truncate group-hover:text-blue-600 transition-colors">
            {testi.nama_klien}
          </h4>
          <p className="text-[10px] sm:text-xs text-slate-500 truncate">
            {testi.jabatan}{" "}
            {testi.perusahaan_instansi ? `• ${testi.perusahaan_instansi}` : ""}
          </p>
        </div>
      </div>
    </>
  );

  return (
    <section id="testimoni" className="py-16 sm:py-20 bg-white overflow-hidden">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Header Judul & Navigasi: Rata tengah di Mobile, Fleksibel di Desktop */}
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true, amount: 0.25 }}
          transition={{ duration: 0.5, ease: "easeOut" }}
          className="flex flex-col md:flex-row md:items-end justify-between mb-10 md:mb-12 text-center md:text-left"
        >
          <div>
            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-blue-50 text-blue-600 border border-blue-100 mb-3">
              <span className="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse" />
              Ulasan Klien
            </span>
            <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
              Kepuasan Klien Prioritas Kami
            </h2>
            <motion.div
              initial={{ scaleX: 0 }}
              whileInView={{ scaleX: 1 }}
              viewport={{ once: true }}
              transition={{ duration: 0.6, delay: 0.2 }}
              className="h-1 w-20 mx-auto md:mx-0 mt-3 rounded-full bg-gradient-to-r from-blue-600 to-cyan-400 origin-center md:origin-left"
            />
          </div>

          {/* Tombol Navigasi Prev & Next (Simetris di tengah pada HP) */}
          {isCarousel && (
            <div className="flex items-center justify-center gap-3 mt-6 md:mt-0">
              <motion.button
                type="button"
                whileHover={{ scale: 1.08 }}
                whileTap={{ scale: 0.94 }}
                onClick={() => handleScroll("prev")}
                className="w-10 h-10 sm:w-11 sm:h-11 rounded-full border border-slate-300 bg-white hover:bg-blue-50 hover:border-blue-300 text-slate-700 hover:text-blue-600 flex items-center justify-center transition-colors shadow-sm cursor-pointer"
                title="Sebelumnya"
                aria-label="Previous"
              >
                <svg
                  className="w-5 h-5"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2.5"
                  viewBox="0 0 24 24"
                >
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    d="M15.75 19.5L8.25 12l7.5-7.5"
                  />
                </svg>
              </motion.button>
              <motion.button
                type="button"
                whileHover={{ scale: 1.08 }}
                whileTap={{ scale: 0.94 }}
                onClick={() => handleScroll("next")}
                className="w-10 h-10 sm:w-11 sm:h-11 rounded-full border border-slate-300 bg-white hover:bg-blue-50 hover:border-blue-300 text-slate-700 hover:text-blue-600 flex items-center justify-center transition-colors shadow-sm cursor-pointer"
                title="Berikutnya"
                aria-label="Next"
              >
                <svg
                  className="w-5 h-5"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2.5"
                  viewBox="0 0 24 24"
                >
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    d="M8.25 4.5l7.5 7.5-7.5 7.5"
                  />
                </svg>
              </motion.button>
            </div>
          )}
        </motion.div>

        {isCarousel ? (
          /* CAROUSEL MODE: Snap Center, Lebar Pas di HP, Tidak Terpotong Rata Kiri */
          <div
            ref={scrollContainerRef}
            className="flex gap-4 sm:gap-6 overflow-x-auto pb-6 pt-2 scroll-smooth snap-x snap-mandatory select-none no-scrollbar px-1"
            style={{ scrollbarWidth: "none", msOverflowStyle: "none" }}
          >
            {testimonials.map((testi, index) => (
              <motion.div
                key={testi.id}
                initial={{ opacity: 0, y: 24 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, amount: 0.15 }}
                transition={{
                  duration: 0.45,
                  delay: Math.min(index * 0.1, 0.4),
                  ease: [0.22, 1, 0.36, 1],
                }}
                whileHover={{
                  y: -6,
                  transition: { duration: 0.2 },
                }}
                className="group testimonial-card w-[86vw] sm:w-80 md:w-96 max-w-sm flex-shrink-0 snap-center bg-slate-50 hover:bg-white p-6 sm:p-7 rounded-3xl border border-slate-200/80 hover:border-blue-200 shadow-sm hover:shadow-xl hover:shadow-blue-500/10 transition-colors duration-300 flex flex-col justify-between"
              >
                {renderCardContent(testi)}
              </motion.div>
            ))}
          </div>
        ) : (
          /* GRID RATA TENGAH (Jika data <= 3) */
          <div className="flex flex-wrap justify-center gap-6 sm:gap-8">
            {testimonials.map((testi, index) => (
              <motion.div
                key={testi.id}
                initial={{ opacity: 0, y: 24 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, amount: 0.15 }}
                transition={{
                  duration: 0.45,
                  delay: index * 0.12,
                  ease: [0.22, 1, 0.36, 1],
                }}
                whileHover={{
                  y: -6,
                  transition: { duration: 0.2 },
                }}
                className="group w-full sm:w-[calc(50%-1rem)] lg:w-[calc(33.333%-1.5rem)] max-w-md bg-slate-50 hover:bg-white p-6 sm:p-7 rounded-3xl border border-slate-200/80 hover:border-blue-200 shadow-sm hover:shadow-xl hover:shadow-blue-500/10 transition-colors duration-300 flex flex-col justify-between"
              >
                {renderCardContent(testi)}
              </motion.div>
            ))}
          </div>
        )}
      </div>
    </section>
  );
}