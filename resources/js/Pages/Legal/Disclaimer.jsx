import React from 'react';
import { Head, usePage } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';

const formatIndonesianDate = (value) => {
    if (!value) return null;

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value);

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);
};

export default function Disclaimer({ company = null, legalMeta = null, seo = null }) {
    const { props } = usePage();
    const profil = props?.profil || {};

    const brandName =
        legalMeta?.brandName ||
        company?.nama_perusahaan ||
        profil?.nama ||
        'Situs Ini';

    const domain =
        legalMeta?.domain ||
        (typeof window !== 'undefined' ? window.location.hostname : '');

    const contactEmail =
        legalMeta?.email ||
        company?.email ||
        profil?.email ||
        null;

    const rawUpdatedAt =
        legalMeta?.updatedAt ||
        company?.updated_at ||
        null;

    const formattedUpdatedAt = formatIndonesianDate(rawUpdatedAt);

    const pageTitle =
        seo?.title || `Disclaimer (Sanggahan) - ${brandName}`;

    const pageDescription =
        seo?.description ||
        `Halaman sanggahan (Disclaimer) resmi ${brandName} terkait informasi teknologi, tutorial pemrograman, modul ajar, dan panduan layanan.`;

    return (
        <div className="min-h-screen flex flex-col bg-gray-50 text-gray-800">
            <Head title={pageTitle}>
                <meta name="description" content={pageDescription} />
                {seo?.url && <link rel="canonical" href={seo.url} />}
            </Head>

            <Navbar />

            <main className="flex-grow max-w-4xl mx-auto px-4 py-12 w-full">
                <div className="mb-6">
                    <h1 className="text-3xl font-bold text-slate-900">
                        Disclaimer (Sanggahan)
                    </h1>
                    {formattedUpdatedAt && (
                        <p className="text-sm text-gray-500 mt-1">
                            Terakhir diperbarui: {formattedUpdatedAt}
                        </p>
                    )}
                </div>

                <div className="bg-white p-6 md:p-8 rounded-xl shadow-sm space-y-4 leading-relaxed text-gray-700">
                    <p>
                        Seluruh informasi, tutorial pemrograman, perangkat ajar, dan panduan perbaikan perangkat keras yang diterbitkan di website <strong>{brandName}</strong>
                        {domain ? ` (${domain})` : ''} disajikan dengan itikad baik dan hanya untuk tujuan informasi serta edukasi umum.
                    </p>

                    <h2 className="text-xl font-semibold text-slate-900 pt-2">
                        1. Batasan Tanggung Jawab Teknis
                    </h2>
                    <p>
                        <strong>{brandName}</strong> tidak memberikan jaminan mutlak atas kelengkapan, keandalan, dan keakuratan informasi ini. Segala tindakan yang Anda lakukan berdasarkan tutorial teknis maupun panduan servis perangkat keras di website ini sepenuhnya merupakan tanggung jawab Anda sendiri. Kami tidak bertanggung jawab atas kerugian atau kerusakan perangkat akibat kesalahan eksekusi mandiri.
                    </p>

                    <h2 className="text-xl font-semibold text-slate-900 pt-2">
                        2. Tautan Eksternal
                    </h2>
                    <p>
                        Melalui website kami, Anda dapat mengunjungi situs web eksternal melalui hyperlink. Meskipun kami berupaya hanya menyediakan tautan berkualitas dan etis, kami tidak memiliki kendali atas isi dan perubahan kebijakan pada situs pihak ketiga tersebut.
                    </p>

                    {contactEmail && (
                        <>
                            <h2 className="text-xl font-semibold text-slate-900 pt-2">
                                3. Kontak Klarifikasi
                            </h2>
                            <p>
                                Jika Anda menemukan kekeliruan teknis atau ingin mengajukan pertanyaan terkait konten di situs ini, silakan hubungi{' '}
                                <a
                                    href={`mailto:${contactEmail}`}
                                    className="text-blue-600 hover:underline"
                                >
                                    {contactEmail}
                                </a>
                                .
                            </p>
                        </>
                    )}
                </div>
            </main>

            <Footer />
        </div>
    );
}