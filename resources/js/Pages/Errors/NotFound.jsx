import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function NotFound({ isBerita, requestedPath, seo }) {
    return (
        <>
            <Head title={seo?.title || '404 - Al-Fatih Solution'}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>

            <main className="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center px-6 py-16">
                <div className="max-w-xl w-full rounded-2xl border border-slate-800 bg-slate-900/80 p-8 shadow-2xl">
                    <span className="inline-flex items-center rounded-full bg-amber-500/15 px-3 py-1 text-xs font-semibold text-amber-300 border border-amber-500/30">
                        HTTP 404 • Konten Tidak Tersedia
                    </span>

                    <h1 className="mt-4 text-3xl font-bold tracking-tight text-white">
                        {isBerita ? 'Artikel tidak ditemukan' : 'Halaman tidak ditemukan'}
                    </h1>

                    <p className="mt-3 text-sm leading-relaxed text-slate-300">
                        {isBerita
                            ? 'Artikel dengan tautan tersebut mungkin belum dipublikasikan (masih draf/terjadwal), sudah dihapus, atau alamat slug-nya telah diperbarui.'
                            : 'Tautan yang Anda buka tidak tersedia atau sudah dipindahkan ke alamat lain.'}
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
                            Jelajahi Berita & Tutorial
                        </Link>

                        <Link
                            href="/"
                            className="inline-flex items-center justify-center rounded-lg border border-slate-700 bg-slate-800/70 px-4 py-2.5 text-sm font-semibold text-slate-200 hover:bg-slate-800 transition"
                        >
                            Kembali ke Beranda
                        </Link>
                    </div>

                    <div className="mt-8 border-t border-slate-800 pt-5 text-xs text-slate-400 flex flex-wrap gap-4">
                        <Link href="/tentang-kami" className="hover:text-slate-200">Tentang Kami</Link>
                        <Link href="/privacy-policy" className="hover:text-slate-200">Kebijakan Privasi</Link>
                        <Link href="/terms" className="hover:text-slate-200">Syarat & Ketentuan</Link>
                    </div>
                </div>
            </main>
        </>
    );
}