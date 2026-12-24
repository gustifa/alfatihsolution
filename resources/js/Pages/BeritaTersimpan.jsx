import React, { useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';
import PostThumbnail from '@/Components/PostThumbnail';

export default function BeritaTersimpan({ posts }) {
    const { profil } = usePage().props;
    const namaPerusahaan = profil?.nama || 'Al-Fatih Solution';

    const initialData = posts?.data || (Array.isArray(posts) ? posts : []);
    const paginationLinks = posts?.links || [];

    const [items, setItems] = useState(initialData);
    const [removingSlug, setRemovingSlug] = useState(null);
    const [notice, setNotice] = useState(null);

    const getCsrfToken = () => {
        if (typeof document === 'undefined') return '';

        const metaToken = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content');
        if (metaToken) return metaToken;

        const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[1]) : '';
    };

    const showNotice = (message) => {
        setNotice(message);
        setTimeout(() => {
            setNotice((prev) => (prev === message ? null : prev));
        }, 3000);
    };

    const handleRemoveBookmark = async (post) => {
        if (!post?.slug || removingSlug) return;

        setRemovingSlug(post.slug);
        try {
            const token = getCsrfToken();
            const res = await fetch(`/berita/${post.slug}/bookmark`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(token ? { 'X-CSRF-TOKEN': token, 'X-XSRF-TOKEN': token } : {}),
                },
                credentials: 'same-origin',
            });

            if (res.status === 401) {
                window.location.href = `/login?redirect=${encodeURIComponent('/tersimpan')}`;
                return;
            }

            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }

            const data = await res.json();
            if (!data.bookmarked) {
                setItems((prev) => prev.filter((item) => item.id !== post.id));
                showNotice('Artikel dihapus dari daftar bacaan tersimpan.');
            }
        } catch (err) {
            console.error(err);
            showNotice('Gagal menghapus artikel dari daftar bacaan.');
        } finally {
            setRemovingSlug(null);
        }
    };

    const getRingkasan = (post) => {
        if (post.meta_description) return post.meta_description;
        if (post.content) {
            const plainText = post.content.replace(/<[^>]*>?/gm, '');
            return plainText.length > 140 ? `${plainText.substring(0, 140)}...` : plainText;
        }
        return `Baca panduan dan artikel lengkap di ${namaPerusahaan}.`;
    };

    const formatCount = (value) => Number(value || 0).toLocaleString('id-ID');

    return (
        <div className="min-h-screen flex flex-col bg-slate-50 text-slate-800">
            <Head title={`Daftar Bacaan Tersimpan | ${namaPerusahaan}`} />

            <Navbar />

            <main className="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12">
                {/* Header */}
                <div className="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div>
                        <span className="inline-block px-3.5 py-1 text-xs font-bold tracking-wider text-amber-700 uppercase bg-amber-100 rounded-full mb-3">
                            Bookmark Pribadi
                        </span>
                        <h1 className="text-3xl md:text-4xl font-extrabold text-slate-900">
                            Daftar Bacaan Tersimpan
                        </h1>
                        <p className="text-slate-600 text-sm md:text-base mt-2">
                            Artikel dan tutorial yang Anda simpan untuk dibaca kembali di {namaPerusahaan}.
                        </p>
                    </div>

                    <Link
                        href="/berita"
                        className="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-100 transition shadow-sm"
                    >
                        &larr; Jelajahi Semua Artikel
                    </Link>
                </div>

                {/* Notifikasi */}
                {notice && (
                    <div className="mb-6 px-4 py-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 text-xs sm:text-sm font-semibold">
                        {notice}
                    </div>
                )}

                {items.length > 0 ? (
                    <>
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                            {items.map((post) => {
                                const tanggalTerbit = post.published_at || post.created_at;
                                const isRemoving = removingSlug === post.slug;

                                return (
                                    <article
                                        key={post.id}
                                        className="bg-white rounded-2xl shadow-sm overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col border border-slate-200/80 group"
                                    >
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

                                        <div className="p-6 flex flex-col flex-grow">
                                            <div className="flex items-center flex-wrap gap-2 text-xs text-slate-500 font-medium mb-3">
                                                {tanggalTerbit && (
                                                    <time dateTime={tanggalTerbit}>
                                                        {new Date(tanggalTerbit).toLocaleDateString('id-ID', {
                                                            year: 'numeric',
                                                            month: 'long',
                                                            day: 'numeric',
                                                        })}
                                                    </time>
                                                )}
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

                                            <div className="mt-auto pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                                                <Link
                                                    href={`/berita/${post.slug || post.id}`}
                                                    className="text-blue-600 font-bold hover:text-blue-800 transition-colors inline-flex items-center text-sm"
                                                >
                                                    Baca Artikel &rarr;
                                                </Link>

                                                <button
                                                    type="button"
                                                    onClick={() => handleRemoveBookmark(post)}
                                                    disabled={isRemoving}
                                                    className="px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition disabled:opacity-60"
                                                >
                                                    {isRemoving ? 'Menghapus...' : 'Hapus Simpanan'}
                                                </button>
                                            </div>

                                            <div className="mt-3 flex items-center gap-3 text-[11px] font-semibold text-slate-500">
                                                <span>{formatCount(post.views_count)} views</span>
                                                {Number(post.likes_count || 0) > 0 && (
                                                    <span className="text-rose-600">{formatCount(post.likes_count)} suka</span>
                                                )}
                                                {Number(post.comments_count || 0) > 0 && (
                                                    <span>{formatCount(post.comments_count)} komentar</span>
                                                )}
                                            </div>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>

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
                    <div className="text-center py-20 bg-white rounded-2xl shadow-sm border border-slate-200/80">
                        <h3 className="text-lg font-bold text-slate-900">
                            Belum ada artikel yang disimpan
                        </h3>
                        <p className="text-slate-500 text-sm mt-1">
                            Klik tombol <strong>Simpan</strong> di halaman artikel mana pun agar muncul di sini.
                        </p>
                        <Link
                            href="/berita"
                            className="inline-block mt-5 px-5 py-2.5 bg-blue-600 text-white text-xs font-bold rounded-xl hover:bg-blue-700 transition"
                        >
                            Cari Artikel untuk Disimpan
                        </Link>
                    </div>
                )}
            </main>

            <Footer />
        </div>
    );
}