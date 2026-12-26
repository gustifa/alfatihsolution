import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import Swal from 'sweetalert2';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';
import PostThumbnail from '@/Components/PostThumbnail';
import MobileBottomNav from './HomeSections/MobileBottomNav';
import TrackingModal from './HomeSections/TrackingModal';

export default function Berita({ posts, categories = [], filters = {} }) {
    const { profil, auth } = usePage().props;
    const namaPerusahaan = profil?.nama || 'Al-Fatih Solution';
    const isAuthenticated = Boolean(auth?.user);

    // Mendukung format paginasi Laravel (posts.data) maupun array biasa
    const dataBerita = posts?.data || (Array.isArray(posts) ? posts : []);
    const paginationLinks = posts?.links || [];

    const [searchQuery, setSearchQuery] = useState(filters?.q || '');

    // State Modal & Tracking Servis (untuk tombol tengah MobileBottomNav)
    const [modalTracking, setModalTracking] = useState(false);
    const [noTiket, setNoTiket] = useState('');
    const [loadingTrack, setLoadingTrack] = useState(false);
    const [trackResult, setTrackResult] = useState(null);

    const handleCheckTicket = async (e) => {
        e.preventDefault();

        if (!noTiket.trim()) {
            Swal.fire({
                icon: 'warning',
                title: 'Nomor Tiket Kosong',
                text: 'Harap masukkan nomor tiket servis yang tertera di nota perbaikan Anda!',
                confirmButtonColor: '#2563eb',
            });
            return;
        }

        setLoadingTrack(true);
        setTrackResult(null);

        try {
            const token =
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') || '';
            const res = await fetch('/track-service', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ no_tiket: noTiket.trim() }),
            });

            const json = await res.json();
            if (res.ok) {
                setTrackResult(json.data);
                Swal.fire({
                    icon: 'success',
                    title: 'Tiket Ditemukan!',
                    text: `Perangkat: ${json.data.perangkat} (${json.data.status_servis})`,
                    timer: 2500,
                    showConfirmButton: false,
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Tidak Ditemukan',
                    text:
                        json.message ||
                        'Nomor tiket tidak terdaftar dalam sistem data kami.',
                    confirmButtonColor: '#2563eb',
                });
            }
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Gangguan Server',
                text: 'Gagal terhubung ke sistem. Silakan coba beberapa saat lagi.',
                confirmButtonColor: '#2563eb',
            });
        } finally {
            setLoadingTrack(false);
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        router.get(
            '/berita',
            {
                q: searchQuery || undefined,
                kategori: filters?.kategori || undefined,
                unggulan: filters?.unggulan ? '1' : undefined,
                tersimpan: isAuthenticated && filters?.tersimpan ? '1' : undefined,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleFilterKategori = (slug) => {
        router.get(
            '/berita',
            {
                kategori: slug || undefined,
                q: searchQuery || undefined,
                unggulan: filters?.unggulan ? '1' : undefined,
                tersimpan: isAuthenticated && filters?.tersimpan ? '1' : undefined,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleToggleUnggulan = () => {
        router.get(
            '/berita',
            {
                unggulan: filters?.unggulan ? undefined : '1',
                kategori: filters?.kategori || undefined,
                q: searchQuery || undefined,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleToggleTersimpan = () => {
        if (!isAuthenticated) return;

        router.get(
            '/berita',
            {
                tersimpan: filters?.tersimpan ? undefined : '1',
                kategori: filters?.kategori || undefined,
                q: searchQuery || undefined,
            },
            { preserveState: true, replace: true }
        );
    };

    const getRingkasan = (post) => {
        if (post.meta_description) return post.meta_description;
        if (post.content) {
            const plainText = post.content.replace(/<[^>]*>?/gm, '');
            return plainText.length > 140 ? `${plainText.substring(0, 140)}...` : plainText;
        }
        return `Baca panduan dan artikel lengkap seputar teknologi, pemrograman, dan edukasi di ${namaPerusahaan}.`;
    };

    const formatCount = (value) => Number(value || 0).toLocaleString('id-ID');
    const isSavedActive = isAuthenticated && Boolean(filters?.tersimpan);
    const isFeaturedActive = !isSavedActive && Boolean(filters?.unggulan);
    const hasActiveFilter = Boolean(
        filters?.q || filters?.kategori || isFeaturedActive || isSavedActive
    );

    return (
        <div className="min-h-screen flex flex-col bg-slate-50 text-slate-800 pb-24 lg:pb-0">
            <Head title={`Blog, Tutorial & Artikel IT | ${namaPerusahaan}`} />

            {/* Navbar Dinamis */}
            <Navbar />

            <main className="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12">
                {/* Header Halaman Blog */}
                <div className="mb-10 text-center">
                    <span className="inline-block px-3.5 py-1 text-xs font-bold tracking-wider text-blue-600 uppercase bg-blue-100 rounded-full mb-3">
                        Pusat Edukasi & Wawasan IT
                    </span>
                    <h1 className="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">
                        Blog, Tutorial & Artikel Terbaru
                    </h1>
                    <p className="text-slate-600 max-w-2xl mx-auto text-sm md:text-base">
                        Temukan panduan pengembangan web & aplikasi, penyusunan modul ajar kurikulum, serta tips diagnosa dan perawatan perangkat IT dari tim {namaPerusahaan}.
                    </p>
                </div>

                {/* Bar Pencarian & Filter Kategori */}
                <div className="mb-10 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80">
                    {/* Tab Kategori */}
                    <div className="flex items-center gap-2 overflow-x-auto pb-1 md:pb-0">
                        <button
                            type="button"
                            onClick={() =>
                                router.get(
                                    '/berita',
                                    { q: searchQuery || undefined },
                                    { preserveState: true, replace: true }
                                )
                            }
                            className={`px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition ${
                                !filters?.kategori && !isFeaturedActive && !isSavedActive
                                    ? 'bg-blue-600 text-white shadow-sm'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            }`}
                        >
                            Semua Topik
                        </button>

                        <button
                            type="button"
                            onClick={handleToggleUnggulan}
                            className={`px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition ${
                                isFeaturedActive
                                    ? 'bg-amber-500 text-white shadow-sm'
                                    : 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                            }`}
                        >
                            ★ Unggulan
                        </button>

                        {isAuthenticated && (
                            <button
                                type="button"
                                onClick={handleToggleTersimpan}
                                className={`px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition ${
                                    isSavedActive
                                        ? 'bg-emerald-600 text-white shadow-sm'
                                        : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                }`}
                            >
                                🔖 Tersimpan
                            </button>
                        )}

                        {categories.map((cat) => (
                            <button
                                key={cat.id}
                                type="button"
                                onClick={() => handleFilterKategori(cat.slug)}
                                className={`px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition ${
                                    filters?.kategori === cat.slug
                                        ? 'bg-blue-600 text-white shadow-sm'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                }`}
                            >
                                {cat.name}
                                {typeof cat.posts_count === 'number' ? ` (${cat.posts_count})` : ''}
                            </button>
                        ))}
                    </div>

                    {/* Form Pencarian */}
                    <form onSubmit={handleSearch} className="flex items-center gap-2">
                        <input
                            type="text"
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            placeholder="Cari tutorial atau artikel..."
                            className="w-full md:w-64 px-4 py-2 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                        <button
                            type="submit"
                            className="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                {/* Daftar Kartu Artikel */}
                {dataBerita.length > 0 ? (
                    <>
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                            {dataBerita.map((post) => {
                                const tanggalTerbit = post.published_at || post.created_at;
                                const viewsCount = Number(post.views_count || 0);
                                const likesCount = Number(post.likes_count || 0);
                                const commentsCount = Number(post.comments_count || 0);

                                return (
                                    <article
                                        key={post.id}
                                        className="bg-white rounded-2xl shadow-sm overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col border border-slate-200/80 group"
                                    >
                                        {/* Thumbnail Artikel dengan Fallback Gradient Estetik */}
                                        <Link
                                            href={`/berita/${post.slug || post.id}`}
                                            className="relative h-52 overflow-hidden bg-slate-900 block"
                                        >
                                            <PostThumbnail
                                                image={post.featured_image}
                                                title={post.title}
                                                category={post.category?.name}
                                                companyName={namaPerusahaan}
                                                className="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-500"
                                            />
                                            <div className="absolute top-3 left-3 flex items-center gap-1.5 flex-wrap">
                                                {post.category && post.featured_image && (
                                                    <span className="px-3 py-1 bg-blue-600/95 backdrop-blur-sm text-white text-[11px] font-bold rounded-full shadow">
                                                        {post.category.name}
                                                    </span>
                                                )}
                                                {Boolean(post.is_featured) && (
                                                    <span className="px-2.5 py-1 bg-amber-500/95 backdrop-blur-sm text-white text-[11px] font-bold rounded-full shadow">
                                                        ★ Unggulan
                                                    </span>
                                                )}
                                            </div>
                                        </Link>

                                        {/* Isi Ringkasan Artikel */}
                                        <div className="p-6 flex flex-col flex-grow">
                                            <div className="flex items-center flex-wrap gap-2 text-xs text-slate-500 font-medium mb-3">
                                                <time dateTime={tanggalTerbit}>
                                                    {new Date(tanggalTerbit).toLocaleDateString('id-ID', {
                                                        year: 'numeric',
                                                        month: 'long',
                                                        day: 'numeric',
                                                    })}
                                                </time>
                                                {post.author?.name && (
                                                    <>
                                                        <span>•</span>
                                                        <span>{post.author.name}</span>
                                                    </>
                                                )}
                                                {post.reading_time > 0 && (
                                                    <>
                                                        <span>•</span>
                                                        <span>{post.reading_time} mnt baca</span>
                                                    </>
                                                )}
                                            </div>

                                            <h2 className="text-lg font-bold text-slate-900 mb-3 line-clamp-2 leading-snug group-hover:text-blue-600 transition-colors">
                                                <Link href={`/berita/${post.slug || post.id}`}>
                                                    {post.title}
                                                </Link>
                                            </h2>

                                            <p className="text-slate-600 text-sm mb-5 line-clamp-3 leading-relaxed">
                                                {getRingkasan(post)}
                                            </p>

                                            {/* Metrik Engagement + Tombol Baca */}
                                            <div className="mt-auto pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                                                <Link
                                                    href={`/berita/${post.slug || post.id}`}
                                                    className="text-blue-600 font-bold hover:text-blue-800 transition-colors inline-flex items-center text-sm"
                                                >
                                                    Baca Selengkapnya
                                                    <svg
                                                        className="w-4 h-4 ml-1.5 transition-transform group-hover:translate-x-1"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        viewBox="0 0 24 24"
                                                    >
                                                        <path
                                                            strokeLinecap="round"
                                                            strokeLinejoin="round"
                                                            strokeWidth={2}
                                                            d="M14 5l7 7m0 0l-7 7m7-7H3"
                                                        />
                                                    </svg>
                                                </Link>

                                                <div className="flex items-center gap-3 text-[11px] font-semibold text-slate-500">
                                                    <span title="Jumlah dibaca" className="inline-flex items-center gap-1">
                                                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        </svg>
                                                        {formatCount(viewsCount)}
                                                    </span>

                                                    {likesCount > 0 && (
                                                        <span title="Jumlah suka" className="inline-flex items-center gap-1 text-rose-600">
                                                            <svg className="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                                                            </svg>
                                                            {formatCount(likesCount)}
                                                        </span>
                                                    )}

                                                    {commentsCount > 0 && (
                                                        <span title="Jumlah komentar" className="inline-flex items-center gap-1">
                                                            <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                                            </svg>
                                                            {formatCount(commentsCount)}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>

                        {/* Navigasi Halaman (Pagination) */}
                        {paginationLinks.length > 3 && (
                            <nav
                                aria-label="Pagination"
                                className="mt-12 flex flex-wrap justify-center items-center gap-2"
                            >
                                {paginationLinks.map((link, index) =>
                                    link.url ? (
                                        <Link
                                            key={index}
                                            href={link.url}
                                            preserveScroll
                                            className={`px-4 py-2 rounded-xl text-xs font-bold transition ${
                                                link.active
                                                    ? 'bg-blue-600 text-white shadow'
                                                    : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ) : (
                                        <span
                                            key={index}
                                            className="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 bg-slate-100 cursor-not-allowed"
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    )
                                )}
                            </nav>
                        )}
                    </>
                ) : (
                    /* Empty State Jika Belum Ada Artikel atau Pencarian Kosong */
                    <div className="text-center py-20 bg-white rounded-2xl shadow-sm border border-slate-200/80">
                        <svg
                            className="w-16 h-16 mx-auto text-slate-300 mb-4"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                strokeWidth="1.5"
                                d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10l1 1h4a2 2 0 012 2v12a2 2 0 01-2 2z"
                            />
                        </svg>
                        <h3 className="text-lg font-bold text-slate-900">
                            {hasActiveFilter
                                ? 'Artikel tidak ditemukan'
                                : 'Belum ada artikel yang diterbitkan'}
                        </h3>
                        <p className="text-slate-500 text-sm mt-1">
                            {hasActiveFilter
                                ? 'Coba gunakan kata kunci lain atau tampilkan semua topik.'
                                : 'Pastikan artikel di panel admin Filament berstatus "Published".'}
                        </p>
                        {hasActiveFilter && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearchQuery('');
                                    router.get('/berita', {}, { preserveState: true, replace: true });
                                }}
                                className="mt-4 px-5 py-2 bg-blue-600 text-white text-xs font-bold rounded-xl hover:bg-blue-700 transition"
                            >
                                Reset Filter
                            </button>
                        )}
                    </div>
                )}
            </main>

            {/* Footer Terpadu (Lengkap dengan Link Legal AdSense) */}
            <Footer />

            {/* Modal Lacak Servis untuk tombol tengah MobileBottomNav */}
            <TrackingModal
                isOpen={modalTracking}
                onClose={() => setModalTracking(false)}
                noTiket={noTiket}
                setNoTiket={setNoTiket}
                onCheckTicket={handleCheckTicket}
                loadingTrack={loadingTrack}
                trackResult={trackResult}
            />

            {/* Navigasi Bawah Mobile (< 1024px) */}
            <MobileBottomNav onOpenTracking={() => setModalTracking(true)} />
        </div>
    );
}