import React from 'react';
import { Head, Link } from '@inertiajs/react';

const REASON_COPY = {
    draft: {
        badge: 'HTTP 404 • Masih Berupa Draf',
        heading: 'Artikel belum dipublikasikan',
        description:
            'Artikel dengan tautan ini masih berstatus draf dan belum tersedia untuk umum.',
    },
    scheduled: {
        badge: 'HTTP 404 • Terjadwal',
        heading: 'Artikel sedang dijadwalkan',
        description:
            'Artikel ini sudah dijadwalkan untuk tayang dan akan otomatis tersedia sesuai waktu publikasinya.',
    },
    archived: {
        badge: 'HTTP 404 • Diarsipkan',
        heading: 'Artikel telah diarsipkan',
        description:
            'Artikel ini sudah tidak aktif di etalase utama atau telah diarsipkan.',
    },
    not_found: {
        badge: 'HTTP 404 • Konten Tidak Tersedia',
        heading: 'Artikel tidak ditemukan',
        description:
            'Artikel dengan tautan tersebut mungkin belum dipublikasikan, sudah dihapus, atau alamat slug-nya telah diperbarui.',
    },
};

export default function NotFound({
    isBerita = false,
    reason = 'not_found',
    requestedPath,
    latestPosts = [],
    seo,
}) {
    const copy = isBerita
        ? (REASON_COPY[reason] ?? REASON_COPY.not_found)
        : {
              badge: 'HTTP 404 • Halaman Tidak Ditemukan',
              heading: 'Halaman tidak ditemukan',
              description:
                  'Tautan yang Anda buka tidak tersedia atau sudah dipindahkan ke alamat lain.',
          };

    return (
        <>
            <Head title={seo?.title || '404 - Al-Fatih Solution'}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>

            <main className="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center px-6 py-16">
                <div className="max-w-2xl w-full rounded-2xl border border-slate-800 bg-slate-900/80 p-8 shadow-2xl">
                    <span className="inline-flex items-center rounded-full bg-amber-500/15 px-3 py-1 text-xs font-semibold text-amber-300 border border-amber-500/30">
                        {copy.badge}
                    </span>

                    <h1 className="mt-4 text-3xl font-bold tracking-tight text-white">
                        {copy.heading}
                    </h1>

                    <p className="mt-3 text-sm leading-relaxed text-slate-300">
                        {copy.description}
                    </p>

                    {requestedPath && (
                        <div className="mt-4 rounded-lg bg-slate-950/80 border border-slate-800 px-3 py-2 text-xs text-slate-400 font-mono break-all">
                            {requestedPath}
                        </div>
                    )}

                    <div className="mt-6 flex flex-wrap gap-3">
                        <Link
                            href="/berita"
                            className="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition"
                        >
                            Jelajahi Berita &amp; Tutorial
                        </Link>

                        <Link
                            href="/"
                            className="inline-flex items-center justify-center rounded-lg border border-slate-700 bg-slate-800/70 px-4 py-2.5 text-sm font-semibold text-slate-200 hover:bg-slate-800 transition"
                        >
                            Kembali ke Beranda
                        </Link>
                    </div>

                    {latestPosts.length > 0 && (
                        <section className="mt-8 border-t border-slate-800 pt-6">
                            <h2 className="text-sm font-semibold text-slate-200">
                                Artikel Terbaru untuk Anda
                            </h2>
                            <div className="mt-3 grid gap-3 sm:grid-cols-3">
                                {latestPosts.map((post) => (
                                    <Link
                                        key={post.id ?? post.slug}
                                        href={`/berita/${post.slug}`}
                                        className="group rounded-xl border border-slate-800 bg-slate-950/70 p-3 hover:border-indigo-500/50 transition"
                                    >
                                        {post.featured_image && (
                                            <img
                                                src={`/storage/${post.featured_image}`}
                                                alt={post.title}
                                                className="mb-2.5 h-24 w-full rounded-lg object-cover"
                                                loading="lazy"
                                            />
                                        )}
                                        <p className="text-xs font-semibold text-slate-100 group-hover:text-indigo-300 line-clamp-2">
                                            {post.title}
                                        </p>
                                    </Link>
                                ))}
                            </div>
                        </section>
                    )}

                    <div className="mt-8 border-t border-slate-800 pt-5 text-xs text-slate-400 flex flex-wrap gap-4">
                        <Link href="/tentang-kami" className="hover:text-slate-200">
                            Tentang Kami
                        </Link>
                        <Link href="/privacy-policy" className="hover:text-slate-200">
                            Kebijakan Privasi
                        </Link>
                        <Link href="/terms" className="hover:text-slate-200">
                            Syarat &amp; Ketentuan
                        </Link>
                    </div>
                </div>
            </main>
        </>
    );
}