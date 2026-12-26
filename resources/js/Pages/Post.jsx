import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';

function resolveImageUrl(raw) {
    if (!raw) return null;
    if (/^https?:\/\//i.test(raw)) return raw;
    const clean = String(raw).replace(/^\/+/, '');
    if (clean.startsWith('storage/')) return `/${clean}`;
    return `/storage/${clean}`;
}

function formatDateId(raw) {
    if (!raw) return '';
    const date = new Date(raw);
    if (Number.isNaN(date.getTime())) return '';
    return date.toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
}

export default function Post({ post }) {
    const { props } = usePage();
    const namaPerusahaan = props?.profil?.nama || 'Al-Fatih Solution';
    const formattedDate = formatDateId(post?.published_at || post?.created_at);
    const imageUrl = resolveImageUrl(post?.featured_image);
    const authorName = post?.author?.name || `Tim Redaksi ${namaPerusahaan}`;

    return (
        <div className="max-w-4xl mx-auto px-4 py-8">
            <Head title={`${post?.meta_title || post?.title || 'Artikel'} | ${namaPerusahaan}`} />

            <nav className="mb-8 flex items-center gap-4 text-sm">
                <Link href="/" className="text-blue-600 hover:text-blue-800 hover:underline">
                    &larr; Kembali ke Beranda
                </Link>
                <Link href="/berita" className="text-slate-600 hover:text-slate-900 hover:underline">
                    Semua Artikel
                </Link>
            </nav>

            <article className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                {imageUrl && (
                    <div className="w-full h-[400px] bg-gray-100 overflow-hidden">
                        <img
                            src={imageUrl}
                            alt={post?.title || namaPerusahaan}
                            className="w-full h-full object-contain"
                        />
                    </div>
                )}

                <div className="p-8">
                    <header className="mb-8 border-b pb-6">
                        <h1 className="text-4xl font-bold text-gray-900 mb-4">{post?.title}</h1>
                        <div className="flex items-center text-gray-500 text-sm flex-wrap gap-1">
                            <span>
                                Ditulis oleh <strong className="text-gray-700">{authorName}</strong>
                            </span>
                            {formattedDate && (
                                <>
                                    <span className="mx-2">•</span>
                                    <time dateTime={post?.published_at || post?.created_at}>
                                        {formattedDate}
                                    </time>
                                </>
                            )}
                        </div>
                    </header>

                    <div
                        className="text-gray-800 text-lg leading-relaxed space-y-4"
                        dangerouslySetInnerHTML={{ __html: post?.content || '' }}
                    />
                </div>
            </article>
        </div>
    );
}