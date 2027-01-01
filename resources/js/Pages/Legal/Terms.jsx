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

export default function Terms({ company = null, legalMeta = null, seo = null }) {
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
    const showItServices = legalMeta?.hasItServices ?? true;

    const pageTitle =
        seo?.title || `Syarat & Ketentuan (Terms of Service) - ${brandName}`;

    const pageDescription =
        seo?.description ||
        `Syarat dan ketentuan penggunaan situs, layanan, serta produk digital ${brandName}.`;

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
                        Syarat &amp; Ketentuan (Terms of Service)
                    </h1>
                    {formattedUpdatedAt && (
                        <p className="text-sm text-gray-500 mt-1">
                            Terakhir diperbarui: {formattedUpdatedAt}
                        </p>
                    )}
                </div>

                <div className="bg-white p-6 md:p-8 rounded-xl shadow-sm space-y-4 leading-relaxed text-gray-700">
                    <p>
                        Selamat datang di <strong>{brandName}</strong>
                        {domain ? ` (${domain})` : ''}. Dengan mengakses website ini, Anda dianggap telah membaca, memahami, dan menyetujui syarat dan ketentuan penggunaan berikut:
                    </p>

                    <h2 className="text-xl font-semibold text-slate-900 pt-2">
                        1. Hak Kekayaan Intelektual
                    </h2>
                    <p>
                        Kecuali dinyatakan lain, <strong>{brandName}</strong> memegang hak kekayaan intelektual atas seluruh materi artikel, modul ajar, desain, dan kode sumber produk digital yang dipublikasikan di situs ini. Dilarang memperjualbelikan ulang produk berbayar tanpa izin tertulis.
                    </p>

                    {showItServices && (
                        <>
                            <h2 className="text-xl font-semibold text-slate-900 pt-2">
                                2. Layanan Jasa &amp; Servis IT
                            </h2>
                            <p>
                                Estimasi biaya dan waktu pengerjaan pengembangan aplikasi maupun perbaikan perangkat keras ditentukan berdasarkan hasil diagnosa teknis dan kesepakatan bersama melalui sistem tiket servis atau pesanan konsultasi.
                            </p>
                        </>
                    )}

                    {contactEmail && (
                        <>
                            <h2 className="text-xl font-semibold text-slate-900 pt-2">
                                {showItServices ? '3. Kontak' : '2. Kontak'}
                            </h2>
                            <p>
                                Untuk pertanyaan terkait syarat dan ketentuan ini, silakan hubungi{' '}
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