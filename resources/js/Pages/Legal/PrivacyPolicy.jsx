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

export default function PrivacyPolicy({ company = null, legalMeta = null, seo = null }) {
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

    const address =
        legalMeta?.address ||
        company?.alamat ||
        profil?.alamat ||
        null;

    const rawUpdatedAt =
        legalMeta?.updatedAt ||
        company?.updated_at ||
        null;

    const formattedUpdatedAt = formatIndonesianDate(rawUpdatedAt);

    const pageTitle =
        seo?.title || `Kebijakan Privasi (Privacy Policy) - ${brandName}`;

    const pageDescription =
        seo?.description ||
        `Kebijakan Privasi resmi ${brandName} mengenai pengelolaan data pengunjung, penggunaan cookie, serta layanan periklanan Google AdSense.`;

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
                        Kebijakan Privasi (Privacy Policy)
                    </h1>
                    {formattedUpdatedAt && (
                        <p className="text-sm text-gray-500 mt-1">
                            Terakhir diperbarui: {formattedUpdatedAt}
                        </p>
                    )}
                </div>

                <div className="bg-white p-6 md:p-8 rounded-xl shadow-sm space-y-4 leading-relaxed text-gray-700">
                    <p>
                        Di <strong>{brandName}</strong>
                        {domain ? ` (${domain})` : ''}, privasi pengunjung adalah prioritas utama kami. Dokumen Kebijakan Privasi ini berisi jenis informasi yang dikumpulkan dan dicatat oleh website kami serta bagaimana kami menggunakannya.
                    </p>

                    <h2 className="text-xl font-semibold text-slate-900 pt-2">
                        1. File Log (Log Files)
                    </h2>
                    <p>
                        <strong>{brandName}</strong> mengikuti prosedur standar menggunakan file log. Informasi yang dicatat meliputi alamat IP, jenis browser, Penyedia Layanan Internet (ISP), cap tanggal dan waktu, halaman rujukan/keluar, dan jumlah klik untuk menganalisis tren dan mengelola situs.
                    </p>

                    <h2 className="text-xl font-semibold text-slate-900 pt-2">
                        2. Cookie dan Google AdSense
                    </h2>
                    <p>
                        Google adalah salah satu vendor pihak ketiga di situs kami. Google menggunakan cookie (termasuk cookie DART) untuk menayangkan iklan kepada pengunjung berdasarkan kunjungan mereka ke situs kami{domain ? ` (${domain})` : ''} dan situs lainnya di internet. Pengunjung dapat menolak penggunaan cookie DART dengan mengunjungi{' '}
                        <a
                            href="https://policies.google.com/technologies/ads"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-blue-600 hover:underline"
                        >
                            Kebijakan Privasi jaringan iklan dan konten Google
                        </a>
                        .
                    </p>

                    <h2 className="text-xl font-semibold text-slate-900 pt-2">
                        3. Persetujuan
                    </h2>
                    <p>
                        Dengan menggunakan situs web kami, Anda dengan ini menyetujui Kebijakan Privasi kami dan menyetujui syarat dan ketentuannya.
                    </p>

                    {(contactEmail || address) && (
                        <>
                            <h2 className="text-xl font-semibold text-slate-900 pt-2">
                                4. Kontak
                            </h2>
                            <p>
                                Jika Anda memiliki pertanyaan terkait Kebijakan Privasi ini, hubungi{' '}
                                <strong>{brandName}</strong>
                                {contactEmail ? (
                                    <>
                                        {' '}melalui email{' '}
                                        <a
                                            href={`mailto:${contactEmail}`}
                                            className="text-blue-600 hover:underline"
                                        >
                                            {contactEmail}
                                        </a>
                                    </>
                                ) : null}
                                {address ? ` (${address})` : ''}.
                            </p>
                        </>
                    )}
                </div>
            </main>

            <Footer />
        </div>
    );
}