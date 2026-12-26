import React, { useState } from "react";
import { Head, Link } from "@inertiajs/react";
import { motion } from "framer-motion";
import Swal from "sweetalert2";

// Import Slices Komponen dari folder HomeSections & Components
import Header from "./HomeSections/Header";
import HeroSection from "./HomeSections/HeroSection";
import MobileSuperAppHero from "./HomeSections/MobileSuperAppHero";
import MobileBottomNav from "./HomeSections/MobileBottomNav";
import ServicesSection from "./HomeSections/ServicesSection";
import PortfoliosSection from "./HomeSections/PortfoliosSection";
import ProductsSection from "./HomeSections/ProductsSection";
import TestimonialsSection from "./HomeSections/TestimonialsSection";
import ContactSection from "./HomeSections/ContactSection";
import TrackingModal from "./HomeSections/TrackingModal";
import ScrollToTop from "./HomeSections/ScrollToTop";
import Footer from "@/Components/Footer";
import PostThumbnail from "@/Components/PostThumbnail";

const sectionReveal = {
  hidden: { opacity: 0, y: 28 },
  visible: {
    opacity: 1,
    y: 0,
    transition: { duration: 0.55, ease: "easeOut" },
  },
};

export default function Home({
  profil = null,
  services = [],
  portfolios = [],
  products = [],
  testimonials = [],
  posts = [],
}) {
  // Normalisasi Data Profil Perusahaan (termasuk logo dinamis dari Filament)
  const company = {
    nama: profil?.nama || "Al-Fatih Solution",
    slogan: profil?.slogan || "Software House & IT Solution",
    logo: profil?.logo || null,
    alamat: profil?.alamat || "Bukittinggi, Sumatera Barat",
    telepon: profil?.telepon || "081234567890",
    email: profil?.email || "admin@alfatihsolution.com",
    heroTagline:
      profil?.hero_tagline ||
      "Solusi Pembuatan Web, Aplikasi, Modul Ajar & Servis IT",
    heroTitle:
      profil?.hero_title ||
      "Tingkatkan Produktivitas Digital & Kebutuhan Teknologi Anda",
    heroSubtitle:
      profil?.hero_subtitle ||
      "Mulai dari perancangan website profesional, aplikasi khusus kasir/sekolah, modul ajar kurikulum siap pakai, hingga perbaikan komputer transparan dengan tracking nota online.",
    whatsapp: profil?.whatsapp_admin || "6281234567890",
  };

  // State UI & Navigasi
  const [mobileMenu, setMobileMenu] = useState(false);
  const [modalTracking, setModalTracking] = useState(false);

  // State Tracking Servis
  const [noTiket, setNoTiket] = useState("");
  const [loadingTrack, setLoadingTrack] = useState(false);
  const [trackResult, setTrackResult] = useState(null);

  // State Formulir Konsultasi & Pesanan
  const [formOrder, setFormOrder] = useState({
    nama_klien: "",
    no_whatsapp: "",
    service_id: "",
    catatan_kebutuhan: "",
  });
  const [loadingOrder, setLoadingOrder] = useState(false);

  // Handler Cek Tiket Servis dengan SweetAlert2
  const handleCheckTicket = async (e) => {
    e.preventDefault();

    if (!noTiket.trim()) {
      Swal.fire({
        icon: "warning",
        title: "Nomor Tiket Kosong",
        text: "Harap masukkan nomor tiket servis yang tertera di nota perbaikan Anda!",
        confirmButtonColor: "#2563eb",
      });
      return;
    }

    setLoadingTrack(true);
    setTrackResult(null);

    try {
      const token =
        document
          .querySelector('meta[name="csrf-token"]')
          ?.getAttribute("content") || "";
      const res = await fetch("/track-service", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": token,
        },
        body: JSON.stringify({ no_tiket: noTiket.trim() }),
      });

      const json = await res.json();
      if (res.ok) {
        setTrackResult(json.data);
        Swal.fire({
          icon: "success",
          title: "Tiket Ditemukan!",
          text: `Perangkat: ${json.data.perangkat} (${json.data.status_servis})`,
          timer: 2500,
          showConfirmButton: false,
        });
      } else {
        Swal.fire({
          icon: "error",
          title: "Tidak Ditemukan",
          text:
            json.message ||
            "Nomor tiket tidak terdaftar dalam sistem data kami.",
          confirmButtonColor: "#2563eb",
        });
      }
    } catch (err) {
      Swal.fire({
        icon: "error",
        title: "Gangguan Server",
        text: "Gagal terhubung ke sistem. Silakan coba beberapa saat lagi.",
        confirmButtonColor: "#2563eb",
      });
    } finally {
      setLoadingTrack(false);
    }
  };

  // Handler Submit Pesanan & Hubungkan ke WhatsApp dengan SweetAlert2
  const handleSubmitOrder = async (e) => {
    e.preventDefault();

    const waPattern = /^(08|628|\+628)[0-9]{8,13}$/;
    if (!waPattern.test(formOrder.no_whatsapp.trim())) {
      Swal.fire({
        icon: "warning",
        title: "Nomor WhatsApp Tidak Valid",
        text: "Gunakan awalan nomor 08 atau 628 (contoh: 081234567890).",
        confirmButtonColor: "#2563eb",
      });
      return;
    }

    const confirmResult = await Swal.fire({
      title: "Kirim Permintaan Konsultasi?",
      text: "Data Anda akan disimpan dan langsung disambungkan ke tim WhatsApp kami.",
      icon: "question",
      showCancelButton: true,
      confirmButtonColor: "#2563eb",
      cancelButtonColor: "#64748b",
      confirmButtonText: "Ya, Sambungkan ke WA!",
      cancelButtonText: "Batal",
    });

    if (!confirmResult.isConfirmed) return;

    setLoadingOrder(true);

    try {
      const token =
        document
          .querySelector('meta[name="csrf-token"]')
          ?.getAttribute("content") || "";
      const res = await fetch("/order-konsultasi", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": token,
        },
        body: JSON.stringify(formOrder),
      });

      const data = await res.json();
      if (data.redirect_wa) {
        Swal.fire({
          icon: "success",
          title: "Berhasil!",
          text: "Membuka WhatsApp Admin Al-Fatih Solution...",
          timer: 1500,
          showConfirmButton: false,
        });

        setFormOrder({
          nama_klien: "",
          no_whatsapp: "",
          service_id: "",
          catatan_kebutuhan: "",
        });

        setTimeout(() => {
          window.open(data.redirect_wa, "_blank");
        }, 1000);
      }
    } catch (err) {
      Swal.fire({
        icon: "error",
        title: "Pengiriman Gagal",
        text: "Terjadi kendala saat menyimpan data pesanan Anda.",
        confirmButtonColor: "#2563eb",
      });
    } finally {
      setLoadingOrder(false);
    }
  };

  return (
    <div className="min-h-screen bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white relative pb-20 lg:pb-0">
      <Head title={`${company.nama} - ${company.slogan}`} />

      {/* 0. Tampilan Mobile Super-App (< 1024px) */}
      <MobileSuperAppHero
        company={company}
        posts={posts}
        onOpenTracking={() => setModalTracking(true)}
      />

      {/* 1 & 2. Header + Hero Section Khusus Desktop (>= 1024px) */}
      <div className="hidden lg:block">
        <Header
          company={company}
          postsCount={posts.length}
          onOpenTracking={() => setModalTracking(true)}
          mobileMenu={mobileMenu}
          setMobileMenu={setMobileMenu}
        />

        <HeroSection
          company={company}
          onOpenTracking={() => setModalTracking(true)}
        />
      </div>

      {/* 3. Seksi Layanan Jasa */}
      <motion.div
        variants={sectionReveal}
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, amount: 0.15 }}
      >
        <ServicesSection
          services={services}
          onSelectService={(serviceId) =>
            setFormOrder((prev) => ({ ...prev, service_id: serviceId }))
          }
        />
      </motion.div>

      {/* 4. Seksi Portofolio Proyek */}
      <motion.div
        variants={sectionReveal}
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, amount: 0.15 }}
      >
        <PortfoliosSection portfolios={portfolios} />
      </motion.div>

      {/* 5. Seksi Katalog Modul Ajar & Produk IT */}
      <motion.div
        variants={sectionReveal}
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, amount: 0.15 }}
      >
        <ProductsSection products={products} company={company} />
      </motion.div>

      {/* 6. Seksi Artikel & Tutorial Terbaru (Internal Linking SEO & AdSense) */}
      {posts.length > 0 && (
        <section id="blog" className="py-20 bg-white border-t border-slate-100">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <motion.div
              variants={sectionReveal}
              initial="hidden"
              whileInView="visible"
              viewport={{ once: true, amount: 0.2 }}
              className="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4"
            >
              <div>
                <span className="inline-flex items-center gap-1.5 px-3.5 py-1 text-xs font-semibold tracking-wider text-blue-600 uppercase bg-blue-50 border border-blue-100 rounded-full mb-3">
                  <span className="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse" />
                  Wawasan & Tutorial IT
                </span>
                <h2 className="text-3xl font-bold text-slate-900">
                  Artikel & Panduan Terbaru
                </h2>
                <div className="h-1 w-20 my-3 rounded-full bg-gradient-to-r from-blue-600 to-cyan-400" />
                <p className="mt-2 text-slate-600 max-w-2xl">
                  Pelajari tutorial pengembangan web, panduan penyusunan modul ajar kurikulum, serta tips perawatan perangkat IT.
                </p>
              </div>
              <Link
                href="/berita"
                className="group inline-flex items-center gap-1.5 text-sm font-semibold text-blue-600 hover:text-blue-700 transition"
              >
                <span>Lihat Semua Artikel</span>
                <span className="inline-block group-hover:translate-x-1 transition-transform">
                  →
                </span>
              </Link>
            </motion.div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
              {posts.map((post, idx) => (
                <motion.article
                  key={post.id}
                  initial={{ opacity: 0, y: 24 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true, amount: 0.15 }}
                  transition={{ duration: 0.45, delay: idx * 0.1 }}
                  className="group bg-slate-50 rounded-2xl overflow-hidden border border-slate-200/80 hover:bg-white hover:border-blue-200 hover:shadow-xl hover:shadow-blue-500/10 hover:-translate-y-1.5 transition-all duration-300 flex flex-col"
                >
                  <Link
                    href={`/berita/${post.slug}`}
                    className="block aspect-video bg-slate-900 overflow-hidden"
                  >
                    <PostThumbnail
                      image={post.featured_image}
                      title={post.title}
                      category={post.category?.name}
                      companyName={company.nama}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                  </Link>
                  <div className="p-6 flex-1 flex flex-col">
                    <div className="flex items-center gap-2 text-xs text-slate-500 mb-3">
                      {post.category && (
                        <span className="px-2.5 py-0.5 bg-blue-100 text-blue-700 font-medium rounded-md">
                          {post.category.name}
                        </span>
                      )}
                      <span>•</span>
                      <time>
                        {new Date(post.published_at || post.created_at).toLocaleDateString("id-ID", {
                          day: "numeric",
                          month: "short",
                          year: "numeric",
                        })}
                      </time>
                    </div>
                    <h3 className="text-lg font-bold text-slate-900 mb-2 line-clamp-2 group-hover:text-blue-600 transition-colors">
                      <Link href={`/berita/${post.slug}`}>{post.title}</Link>
                    </h3>
                    <p className="text-sm text-slate-600 line-clamp-3 mb-4 flex-1">
                      {post.meta_description ||
                        post.content.replace(/<[^>]+>/g, "").slice(0, 130) + "..."}
                    </p>
                    <Link
                      href={`/berita/${post.slug}`}
                      className="text-sm font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 mt-auto"
                    >
                      <span>Baca Selengkapnya</span>
                      <span className="inline-block group-hover:translate-x-1 transition-transform">
                        →
                      </span>
                    </Link>
                  </div>
                </motion.article>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* 7. Seksi Ulasan & Testimoni Klien */}
      <motion.div
        variants={sectionReveal}
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, amount: 0.15 }}
      >
        <TestimonialsSection testimonials={testimonials} />
      </motion.div>

      {/* 8. Formulir Pemesanan & Kontak Konsultasi */}
      <motion.div
        variants={sectionReveal}
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, amount: 0.15 }}
      >
        <ContactSection
          company={company}
          services={services}
          formOrder={formOrder}
          setFormOrder={setFormOrder}
          onSubmitOrder={handleSubmitOrder}
          loadingOrder={loadingOrder}
        />
      </motion.div>

      {/* 9. Footer Terpadu (Lengkap dengan Link Legalitas AdSense) */}
      <Footer />

      {/* 10. Tombol Mengambang WhatsApp (Disesuaikan posisinya agar tidak bertumpuk dengan Bottom Nav di Mobile) */}
      <motion.a
        initial={{ scale: 0, opacity: 0 }}
        animate={{ scale: 1, opacity: 1 }}
        transition={{ type: "spring", stiffness: 260, damping: 20, delay: 0.6 }}
        whileHover={{ scale: 1.1 }}
        whileTap={{ scale: 0.95 }}
        href={`https://wa.me/${company.whatsapp}?text=Halo%20Admin%20${encodeURIComponent(company.nama)},%20saya%20ingin%20konsultasi%20layanan`}
        target="_blank"
        rel="noreferrer"
        className="fixed bottom-24 lg:bottom-6 right-4 lg:right-6 z-40 w-13 h-13 lg:w-14 lg:h-14 bg-emerald-500 hover:bg-emerald-600 text-white rounded-full flex items-center justify-center shadow-xl shadow-emerald-500/30 transition-colors"
        title="Hubungi Admin via WhatsApp"
      >
        <span className="absolute inset-0 rounded-full bg-emerald-400 animate-ping opacity-25 pointer-events-none" />
        <svg className="w-7 h-7 lg:w-8 lg:h-8 fill-current relative z-10" viewBox="0 0 24 24">
          <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.101.005.232-.038.362.275.145.346.491 1.198.534 1.285.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86.173.086.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.144.39-.086s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.099.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.125.556 4.122 1.523 5.864l-1.623 5.964 6.136-1.609c1.678.916 3.597 1.436 5.632 1.436 6.627 0 12-5.373 12-12 0-6.627-5.373-12-12-12z" />
        </svg>
      </motion.a>

      {/* 11. Tombol Menggulung ke Atas (Scroll to Top) */}
      <ScrollToTop />

      {/* 12. Modal Interaktif Lacak Servis */}
      <TrackingModal
        isOpen={modalTracking}
        onClose={() => setModalTracking(false)}
        noTiket={noTiket}
        setNoTiket={setNoTiket}
        onCheckTicket={handleCheckTicket}
        loadingTrack={loadingTrack}
        trackResult={trackResult}
      />

      {/* 13. Navigasi Bawah Ala Mobile Super-App (< 1024px) */}
      <MobileBottomNav onOpenTracking={() => setModalTracking(true)} />
    </div>
  );
}